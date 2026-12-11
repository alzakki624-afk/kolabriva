-- Runtime policies target only the application role. The narrow role lookup runs as
-- the migration role, still subject to forced RLS and the existing self-membership policy.
CREATE FUNCTION kolabriva_admin_access(institution bigint) RETURNS boolean
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
 SELECT current_setting('app.admin_route', true) = 'on'
 AND institution = nullif(current_setting('app.tenant_id', true), '')::bigint
 AND EXISTS (
   SELECT 1 FROM public.tenant_memberships m
   JOIN public.users u ON u.id = m.user_id AND u.current_tenant_id = m.tenant_id
   JOIN public.tenants t ON t.id = m.tenant_id
   WHERE m.tenant_id = institution AND m.user_id = nullif(current_setting('app.user_id', true), '')::bigint
   AND m.status = 'active' AND m.role = 'site_admin' AND NOT u.is_suspended AND t.status = 'active');
$$;
REVOKE ALL ON FUNCTION kolabriva_admin_access(bigint) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION kolabriva_admin_access(bigint) TO __RUNTIME__;

CREATE TABLE cms_content (
 public_id uuid PRIMARY KEY, tenant_id bigint NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
 kind varchar(16) NOT NULL CHECK (kind IN ('hero','section','navigation')), slot varchar(72) NOT NULL,
 title varchar(160) NOT NULL, body text, label varchar(80), href varchar(500),
 position smallint NOT NULL DEFAULT 0, status varchar(16) NOT NULL CHECK (status IN ('draft','published','hidden')),
 image_version uuid, jpeg bytea CHECK (octet_length(jpeg) BETWEEN 1 AND 4194304),
 created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX cms_published_order ON cms_content (tenant_id,status,position,public_id);
ALTER TABLE cms_content ENABLE ROW LEVEL SECURITY;
ALTER TABLE cms_content FORCE ROW LEVEL SECURITY;
CREATE POLICY landing_content ON cms_content FOR SELECT USING (
 status = 'published' AND tenant_id = nullif(current_setting('app.public_cms_tenant',true),'')::bigint
 AND EXISTS (SELECT 1 FROM tenants WHERE id = cms_content.tenant_id AND status = 'active'));

CREATE TABLE custom_features (
 public_id uuid PRIMARY KEY, tenant_id bigint NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
 slug varchar(72) NOT NULL, title varchar(160) NOT NULL, description text, fields jsonb NOT NULL,
 position smallint NOT NULL DEFAULT 0, status varchar(16) NOT NULL CHECK (status IN ('draft','published','hidden')),
 created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(),
 UNIQUE (tenant_id, slug), UNIQUE (tenant_id, public_id)
);
ALTER TABLE custom_features ENABLE ROW LEVEL SECURITY;
ALTER TABLE custom_features FORCE ROW LEVEL SECURITY;
CREATE POLICY published_features ON custom_features FOR SELECT USING (
 status = 'published' AND tenant_id = nullif(current_setting('app.tenant_id',true),'')::bigint AND EXISTS (
 SELECT 1 FROM tenant_memberships m WHERE m.tenant_id = custom_features.tenant_id
 AND m.user_id = nullif(current_setting('app.user_id',true),'')::bigint AND m.status = 'active'));

CREATE TABLE feature_records (
 public_id uuid PRIMARY KEY, tenant_id bigint NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
 feature_id uuid NOT NULL, user_id bigint NOT NULL REFERENCES users(id) ON DELETE CASCADE,
 values jsonb NOT NULL, created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now(),
 FOREIGN KEY (tenant_id,feature_id) REFERENCES custom_features(tenant_id,public_id) ON DELETE RESTRICT
);
CREATE INDEX feature_records_by_owner ON feature_records (tenant_id,feature_id,user_id,created_at DESC);
ALTER TABLE feature_records ENABLE ROW LEVEL SECURITY;
ALTER TABLE feature_records FORCE ROW LEVEL SECURITY;
CREATE POLICY own_feature_entries ON feature_records FOR ALL USING (
 tenant_id = nullif(current_setting('app.tenant_id',true),'')::bigint AND user_id = nullif(current_setting('app.user_id',true),'')::bigint
 AND EXISTS (SELECT 1 FROM custom_features f WHERE f.public_id = feature_id AND f.status = 'published')
);

CREATE POLICY site_admin_list ON tenant_memberships FOR SELECT TO __RUNTIME__ USING (kolabriva_admin_access(tenant_id));
CREATE POLICY site_admin_insert ON tenant_memberships FOR INSERT TO __RUNTIME__ WITH CHECK (
 kolabriva_admin_access(tenant_id) AND role IN ('student','moderator','campus_admin')
 AND EXISTS (SELECT 1 FROM users u WHERE u.id = user_id AND u.current_tenant_id = tenant_id));
CREATE POLICY site_admin_update ON tenant_memberships FOR UPDATE TO __RUNTIME__ USING (
 kolabriva_admin_access(tenant_id) AND role <> 'site_admin'
) WITH CHECK (kolabriva_admin_access(tenant_id) AND role IN ('student','moderator','campus_admin')
 AND EXISTS (SELECT 1 FROM users u WHERE u.id = user_id AND u.current_tenant_id = tenant_id));
CREATE POLICY site_admin_audit ON audit_logs FOR SELECT TO __RUNTIME__ USING (kolabriva_admin_access(tenant_id));
CREATE POLICY provision_site_admin ON tenant_memberships FOR INSERT TO CURRENT_USER WITH CHECK (
 role = 'site_admin' AND status = 'active' AND tenant_id = nullif(current_setting('app.tenant_id',true),'')::bigint
 AND user_id = nullif(current_setting('app.user_id',true),'')::bigint
 AND EXISTS (SELECT 1 FROM users u WHERE u.id = user_id AND u.current_tenant_id = tenant_id));
CREATE POLICY provision_site_admin_audit ON audit_logs FOR INSERT TO CURRENT_USER WITH CHECK (
 actor_id IS NULL AND event = 'operator.site_admin.provisioned' AND tenant_id = nullif(current_setting('app.tenant_id',true),'')::bigint);
CREATE POLICY site_admin_read ON user_reports FOR SELECT TO __RUNTIME__ USING (kolabriva_admin_access(tenant_id));
CREATE POLICY site_admin_review ON user_reports FOR UPDATE TO __RUNTIME__ USING (
 kolabriva_admin_access(tenant_id) AND status IN ('received','reviewing')
) WITH CHECK (kolabriva_admin_access(tenant_id) AND status IN ('reviewing','resolved','dismissed'));

CREATE FUNCTION kolabriva_admin_edit_fields() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF (to_jsonb(NEW) - TG_ARGV) IS DISTINCT FROM (to_jsonb(OLD) - TG_ARGV) THEN
   RAISE EXCEPTION 'Administrative change includes immutable fields' USING ERRCODE = '42501';
 END IF;
 RETURN NEW;
END;
$$;
DROP TRIGGER portfolio_visibility ON portfolio_records;
CREATE TRIGGER portfolio_visibility BEFORE UPDATE ON portfolio_records FOR EACH ROW
 WHEN (kolabriva_admin_access(OLD.tenant_id) IS NOT TRUE) EXECUTE FUNCTION kolabriva_visibility_only();
CREATE TRIGGER portfolio_operator_fields BEFORE UPDATE ON portfolio_records FOR EACH ROW
 WHEN (kolabriva_admin_access(OLD.tenant_id)) EXECUTE FUNCTION kolabriva_admin_edit_fields('title','description','skills','evidence_url','updated_at');
DROP TRIGGER project_tasks_update_guard ON project_tasks;
CREATE TRIGGER project_tasks_update_guard BEFORE UPDATE ON project_tasks FOR EACH ROW
 WHEN (kolabriva_admin_access(OLD.tenant_id) IS NOT TRUE) EXECUTE FUNCTION kolabriva_guard_task_update();
CREATE TRIGGER task_operator_fields BEFORE UPDATE ON project_tasks FOR EACH ROW
 WHEN (kolabriva_admin_access(OLD.tenant_id)) EXECUTE FUNCTION kolabriva_admin_edit_fields('title','details','status','assigned_to','due_at','position','updated_at');
