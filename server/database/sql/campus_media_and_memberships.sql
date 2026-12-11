CREATE TABLE campus_media (
    public_id uuid PRIMARY KEY,
    tenant_id bigint NOT NULL REFERENCES tenants(id),
    title varchar(160) NOT NULL,
    alt_text varchar(250),
    description varchar(2000),
    image_version uuid NOT NULL,
    jpeg bytea NOT NULL CHECK (octet_length(jpeg) BETWEEN 1 AND 4194304),
    width integer NOT NULL CHECK (width BETWEEN 1 AND 1600),
    height integer NOT NULL CHECK (height BETWEEN 1 AND 1600),
    size_bytes integer GENERATED ALWAYS AS (octet_length(jpeg)) STORED,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX campus_media_latest ON campus_media (tenant_id, updated_at DESC, public_id);
ALTER TABLE campus_media ENABLE ROW LEVEL SECURITY;
ALTER TABLE campus_media FORCE ROW LEVEL SECURITY;
CREATE POLICY site_media_manage ON campus_media FOR ALL TO __RUNTIME__
    USING (kolabriva_admin_access(tenant_id)) WITH CHECK (kolabriva_admin_access(tenant_id));
ALTER TABLE cms_content ADD COLUMN image_alt_text varchar(250);

CREATE TABLE removed_memberships (
    tenant_id bigint NOT NULL REFERENCES tenants(id),
    user_id bigint NOT NULL REFERENCES users(id),
    previous_role varchar(24) NOT NULL CHECK (previous_role IN ('student','moderator','campus_admin')),
    previous_status varchar(24) NOT NULL,
    joined_at timestamptz,
    removed_at timestamptz NOT NULL DEFAULT now(),
    PRIMARY KEY (tenant_id, user_id)
);
CREATE INDEX removed_memberships_recent ON removed_memberships (tenant_id,removed_at DESC,user_id);
ALTER TABLE removed_memberships ENABLE ROW LEVEL SECURITY;
ALTER TABLE removed_memberships FORCE ROW LEVEL SECURITY;
CREATE POLICY membership_archive_read ON removed_memberships FOR SELECT TO __RUNTIME__ USING (kolabriva_admin_access(tenant_id));
CREATE POLICY membership_archive_write ON removed_memberships FOR INSERT TO __RUNTIME__ WITH CHECK (
    kolabriva_admin_access(tenant_id) AND user_id <> nullif(current_setting('app.user_id',true),'')::bigint AND EXISTS (
        SELECT 1 FROM tenant_memberships m WHERE m.tenant_id=removed_memberships.tenant_id AND m.user_id=removed_memberships.user_id
        AND m.role=removed_memberships.previous_role AND m.status=removed_memberships.previous_status));
CREATE POLICY membership_archive_restore ON removed_memberships FOR DELETE TO __RUNTIME__ USING (
    kolabriva_admin_access(tenant_id) AND EXISTS (SELECT 1 FROM tenant_memberships m
        WHERE m.tenant_id=removed_memberships.tenant_id AND m.user_id=removed_memberships.user_id));
CREATE POLICY membership_archive_lookup ON removed_memberships FOR SELECT TO CURRENT_USER
    USING (tenant_id = nullif(current_setting('app.tenant_id',true),'')::bigint);
CREATE FUNCTION kolabriva_membership_removed(institution bigint, member bigint) RETURNS boolean
    LANGUAGE sql STABLE SECURITY DEFINER SET search_path=pg_catalog,pg_temp AS $$
    SELECT institution = nullif(current_setting('app.tenant_id',true),'')::bigint AND EXISTS (
        SELECT 1 FROM public.removed_memberships a WHERE a.tenant_id=institution AND a.user_id=member);
$$;
REVOKE ALL ON FUNCTION kolabriva_membership_removed(bigint,bigint) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION kolabriva_membership_removed(bigint,bigint) TO __RUNTIME__;
CREATE POLICY current_member_directory ON user_profiles AS RESTRICTIVE FOR SELECT
    USING (NOT kolabriva_membership_removed(tenant_id,user_id));
CREATE POLICY enrollment_requires_restoration ON tenant_memberships AS RESTRICTIVE FOR INSERT TO __RUNTIME__
    WITH CHECK (NOT kolabriva_membership_removed(tenant_id,user_id) OR kolabriva_admin_access(tenant_id));
CREATE POLICY site_admin_remove ON tenant_memberships FOR DELETE TO __RUNTIME__ USING (
    kolabriva_admin_access(tenant_id) AND role <> 'site_admin' AND user_id <> nullif(current_setting('app.user_id',true),'')::bigint
    AND EXISTS (SELECT 1 FROM removed_memberships a WHERE a.tenant_id=tenant_memberships.tenant_id AND a.user_id=tenant_memberships.user_id));
