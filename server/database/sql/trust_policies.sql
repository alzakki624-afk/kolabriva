CREATE FUNCTION kolabriva_is_moderator() RETURNS boolean LANGUAGE sql STABLE AS $$
    SELECT EXISTS (SELECT 1 FROM tenant_memberships WHERE tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
        AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
        AND status = 'active' AND role IN ('moderator', 'campus_admin'));
$$;

ALTER TABLE user_blocks ENABLE ROW LEVEL SECURITY;
ALTER TABLE user_blocks FORCE ROW LEVEL SECURITY;
CREATE POLICY block_read ON user_blocks FOR SELECT USING (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND NULLIF(current_setting('app.user_id', true), '')::bigint IN (blocker_id, blocked_id)
);
CREATE POLICY block_write ON user_blocks FOR INSERT WITH CHECK (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND blocker_id <> blocked_id
    AND blocker_id = NULLIF(current_setting('app.user_id', true), '')::bigint
    AND EXISTS (SELECT 1 FROM users u WHERE u.id = blocked_id AND u.current_tenant_id = user_blocks.tenant_id)
);
CREATE POLICY block_remove ON user_blocks FOR DELETE USING (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND blocker_id = NULLIF(current_setting('app.user_id', true), '')::bigint
);

ALTER TABLE user_reports ENABLE ROW LEVEL SECURITY;
ALTER TABLE user_reports FORCE ROW LEVEL SECURITY;
CREATE POLICY report_read ON user_reports FOR SELECT USING (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND (reporter_id = NULLIF(current_setting('app.user_id', true), '')::bigint OR kolabriva_is_moderator())
);
CREATE POLICY report_create ON user_reports FOR INSERT WITH CHECK (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND reporter_id = NULLIF(current_setting('app.user_id', true), '')::bigint
    AND status = 'received' AND note IS NULL
);
CREATE POLICY report_review ON user_reports FOR UPDATE USING (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND kolabriva_is_moderator() AND status IN ('received','reviewing')
) WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND kolabriva_is_moderator()
    AND status IN ('reviewing','resolved','dismissed'));

ALTER TABLE audit_logs ENABLE ROW LEVEL SECURITY;
ALTER TABLE audit_logs FORCE ROW LEVEL SECURITY;
CREATE POLICY audit_create ON audit_logs FOR INSERT WITH CHECK (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND actor_id = NULLIF(current_setting('app.user_id', true), '')::bigint
);
CREATE POLICY audit_read ON audit_logs FOR SELECT USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND kolabriva_is_moderator());
CREATE POLICY tenant_membership_operator ON tenant_memberships FOR UPDATE TO kolabriva_migrator USING (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
) WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint);
CREATE POLICY audit_operator ON audit_logs FOR INSERT TO kolabriva_migrator WITH CHECK (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND actor_id IS NULL AND event = 'operator.moderator_role_changed'
);

DROP TRIGGER project_applications_update_guard ON project_applications;
CREATE FUNCTION kolabriva_application_decision() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF OLD.status <> 'pending' OR NEW.status NOT IN ('accepted','rejected') OR
        (to_jsonb(NEW) - ARRAY['status','updated_at']) <> (to_jsonb(OLD) - ARRAY['status','updated_at']) THEN
        RAISE EXCEPTION 'Application decision is not permitted' USING ERRCODE='42501';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER project_applications_update_guard BEFORE UPDATE ON project_applications FOR EACH ROW EXECUTE FUNCTION kolabriva_application_decision();

DROP TRIGGER project_members_update_guard ON project_members;
CREATE FUNCTION kolabriva_membership_decision() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF OLD.member_status <> 'invited' OR NEW.member_status NOT IN ('active','declined') OR
        (to_jsonb(NEW) - ARRAY['member_status','updated_at']) <> (to_jsonb(OLD) - ARRAY['member_status','updated_at']) THEN
        RAISE EXCEPTION 'Project membership update is not permitted' USING ERRCODE='42501';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER project_members_update_guard BEFORE UPDATE ON project_members FOR EACH ROW EXECUTE FUNCTION kolabriva_membership_decision();
CREATE POLICY member_decline_invitation ON project_members FOR UPDATE USING (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND member_status = 'invited'
) WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND member_status = 'declined');

CREATE POLICY portfolio_update_visibility ON portfolio_records FOR UPDATE USING (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
) WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND visibility IN ('private','tenant'));
CREATE FUNCTION kolabriva_visibility_only() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF (to_jsonb(NEW) - ARRAY['visibility','updated_at']) <> (to_jsonb(OLD) - ARRAY['visibility','updated_at']) THEN
        RAISE EXCEPTION 'Only portfolio visibility can change' USING ERRCODE='42501';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER portfolio_visibility BEFORE UPDATE ON portfolio_records FOR EACH ROW EXECUTE FUNCTION kolabriva_visibility_only();
CREATE POLICY ai_conversations_delete_self ON ai_conversations FOR DELETE USING (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
);

CREATE POLICY notifications_decision ON user_notifications FOR INSERT WITH CHECK (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint AND (
        (type = 'application_rejected' AND EXISTS (SELECT 1 FROM project_applications a JOIN projects p ON p.id=a.project_id
            WHERE a.public_id::text = data->>'application_id' AND a.status='rejected' AND a.user_id=user_notifications.user_id
            AND p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint))
        OR (type='project_invite_declined' AND EXISTS (SELECT 1 FROM project_members m JOIN projects p ON p.id=m.project_id
            WHERE p.public_id::text = data->>'project_id' AND m.member_status='declined'
            AND m.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND p.owner_id=user_notifications.user_id))
        OR (type='report_review' AND kolabriva_is_moderator() AND EXISTS (SELECT 1 FROM user_reports r
            WHERE r.public_id::text=data->>'report_id' AND r.reporter_id=user_notifications.user_id))
    )
);
