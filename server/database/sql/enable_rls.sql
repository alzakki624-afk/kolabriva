-- App requests set these transaction-local values after successful authentication.
-- The application DB role MUST be NOBYPASSRLS and must not own these tables.

ALTER TABLE user_profiles ENABLE ROW LEVEL SECURITY;
ALTER TABLE user_profiles FORCE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS user_profiles_tenant_isolation ON user_profiles;
CREATE POLICY user_profiles_tenant_isolation ON user_profiles
  USING (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND (visibility = 'tenant' OR user_id = NULLIF(current_setting('app.user_id', true), '')::bigint)
    AND EXISTS (
      SELECT 1 FROM tenant_memberships tm
      WHERE tm.tenant_id = user_profiles.tenant_id
        AND tm.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
        AND tm.status = 'active'
    )
  )
  WITH CHECK (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
  );

ALTER TABLE tenant_memberships ENABLE ROW LEVEL SECURITY;
ALTER TABLE tenant_memberships FORCE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS tenant_memberships_isolation ON tenant_memberships;
DROP POLICY IF EXISTS tenant_memberships_select_self ON tenant_memberships;
DROP POLICY IF EXISTS tenant_memberships_insert_self ON tenant_memberships;
CREATE POLICY tenant_memberships_select_self ON tenant_memberships FOR SELECT
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint);
CREATE POLICY tenant_memberships_insert_self ON tenant_memberships FOR INSERT
  WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
    AND role = 'student' AND status = 'active');
-- No client/runtime UPDATE or DELETE policy: membership roles/status require a privileged admin workflow.

ALTER TABLE projects ENABLE ROW LEVEL SECURITY;
ALTER TABLE projects FORCE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS projects_tenant_isolation ON projects;
DROP POLICY IF EXISTS projects_select_tenant ON projects;
DROP POLICY IF EXISTS projects_insert_owner ON projects;
DROP POLICY IF EXISTS projects_update_owner ON projects;
DROP POLICY IF EXISTS projects_delete_owner ON projects;
CREATE POLICY projects_select_tenant ON projects FOR SELECT
  USING (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND EXISTS (SELECT 1 FROM tenant_memberships tm
      WHERE tm.tenant_id = projects.tenant_id
        AND tm.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
        AND tm.status = 'active')
    AND (status IN ('open', 'in_progress', 'completed') OR owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint)
  );
CREATE POLICY projects_insert_owner ON projects FOR INSERT
  WITH CHECK (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint
    AND EXISTS (SELECT 1 FROM tenant_memberships tm
      WHERE tm.tenant_id = projects.tenant_id
        AND tm.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
        AND tm.status = 'active')
  );
CREATE POLICY projects_update_owner ON projects FOR UPDATE
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint)
  WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint);
CREATE POLICY projects_delete_owner ON projects FOR DELETE
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint);

CREATE OR REPLACE FUNCTION kolabriva_guard_project_identity() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.id <> OLD.id OR NEW.public_id <> OLD.public_id
    OR NEW.tenant_id <> OLD.tenant_id OR NEW.owner_id <> OLD.owner_id THEN
    RAISE EXCEPTION 'Project identity fields are immutable' USING ERRCODE = '42501';
  END IF;
  RETURN NEW;
END;
$$;
DROP TRIGGER IF EXISTS projects_identity_guard ON projects;
CREATE TRIGGER projects_identity_guard BEFORE UPDATE ON projects
  FOR EACH ROW EXECUTE FUNCTION kolabriva_guard_project_identity();

ALTER TABLE project_applications ENABLE ROW LEVEL SECURITY;
ALTER TABLE project_applications FORCE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS applications_tenant_isolation ON project_applications;
DROP POLICY IF EXISTS applications_select_participant ON project_applications;
DROP POLICY IF EXISTS applications_insert_applicant ON project_applications;
DROP POLICY IF EXISTS applications_update_project_owner ON project_applications;
CREATE POLICY applications_select_participant ON project_applications FOR SELECT
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND (user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
      OR EXISTS (SELECT 1 FROM projects p WHERE p.id = project_applications.project_id
        AND p.tenant_id = project_applications.tenant_id
        AND p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint)));
CREATE POLICY applications_insert_applicant ON project_applications FOR INSERT
  WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
    AND status = 'pending'
    AND EXISTS (SELECT 1 FROM projects p WHERE p.id = project_applications.project_id
      AND p.tenant_id = project_applications.tenant_id AND p.status = 'open'));
CREATE POLICY applications_update_project_owner ON project_applications FOR UPDATE
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND EXISTS (SELECT 1 FROM projects p WHERE p.id = project_applications.project_id
      AND p.tenant_id = project_applications.tenant_id
      AND p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint))
  WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND EXISTS (SELECT 1 FROM projects p WHERE p.id = project_applications.project_id
      AND p.tenant_id = project_applications.tenant_id
      AND p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint));

CREATE OR REPLACE FUNCTION kolabriva_guard_application_update() RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE current_user_id bigint := NULLIF(current_setting('app.user_id', true), '')::bigint;
DECLARE project_owner_id bigint;
BEGIN
  SELECT owner_id INTO project_owner_id FROM projects WHERE id = OLD.project_id;
  IF project_owner_id IS DISTINCT FROM current_user_id
    OR NEW.id <> OLD.id OR NEW.public_id <> OLD.public_id
    OR NEW.tenant_id <> OLD.tenant_id OR NEW.project_id <> OLD.project_id
    OR NEW.user_id <> OLD.user_id OR NEW.message IS DISTINCT FROM OLD.message
    OR NEW.created_at <> OLD.created_at
    OR OLD.status <> 'pending' OR NEW.status <> 'accepted' THEN
    RAISE EXCEPTION 'Application update is not permitted' USING ERRCODE = '42501';
  END IF;
  RETURN NEW;
END;
$$;
DROP TRIGGER IF EXISTS project_applications_update_guard ON project_applications;
CREATE TRIGGER project_applications_update_guard BEFORE UPDATE ON project_applications
  FOR EACH ROW EXECUTE FUNCTION kolabriva_guard_application_update();

ALTER TABLE project_members ENABLE ROW LEVEL SECURITY;
ALTER TABLE project_members FORCE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS project_members_tenant_isolation ON project_members;
DROP POLICY IF EXISTS project_members_select ON project_members;
DROP POLICY IF EXISTS project_members_insert_owner ON project_members;
DROP POLICY IF EXISTS project_members_update_invitation ON project_members;
DROP POLICY IF EXISTS project_members_delete_owner ON project_members;
CREATE POLICY project_members_select ON project_members FOR SELECT
  USING (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND (user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
      OR EXISTS (SELECT 1 FROM projects p WHERE p.id = project_members.project_id
        AND p.tenant_id = project_members.tenant_id
        AND p.status IN ('open', 'in_progress', 'completed')))
  );
-- Only the project owner can create an invitation or add a member row.
CREATE POLICY project_members_insert_owner ON project_members FOR INSERT
  WITH CHECK (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND EXISTS (SELECT 1 FROM projects p WHERE p.id = project_members.project_id
      AND p.tenant_id = project_members.tenant_id
      AND p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint)
  );
-- Invitees may only transition their own invited row to active; owners manage their project's rows.
CREATE POLICY project_members_update_invitation ON project_members FOR UPDATE
  USING (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND ( (user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND member_status = 'invited')
      OR EXISTS (SELECT 1 FROM projects p WHERE p.id = project_members.project_id
        AND p.tenant_id = project_members.tenant_id
        AND p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint) )
  )
  WITH CHECK (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND ( EXISTS (SELECT 1 FROM projects p WHERE p.id = project_members.project_id
          AND p.tenant_id = project_members.tenant_id
          AND p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint)
      OR (user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND member_status = 'active') )
  );
CREATE POLICY project_members_delete_owner ON project_members FOR DELETE
  USING (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND EXISTS (SELECT 1 FROM projects p WHERE p.id = project_members.project_id
      AND p.tenant_id = project_members.tenant_id
      AND p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint)
  );

CREATE OR REPLACE FUNCTION kolabriva_guard_project_member_update() RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE current_user_id bigint := NULLIF(current_setting('app.user_id', true), '')::bigint;
DECLARE project_owner_id bigint;
BEGIN
  SELECT owner_id INTO project_owner_id FROM projects WHERE id = OLD.project_id;
  IF project_owner_id = current_user_id THEN
    RETURN NEW;
  END IF;
  IF OLD.user_id = current_user_id AND OLD.member_status = 'invited' AND NEW.member_status = 'active'
    AND NEW.id = OLD.id
    AND NEW.tenant_id = OLD.tenant_id AND NEW.project_id = OLD.project_id
    AND NEW.user_id = OLD.user_id AND NEW.role = OLD.role
    AND NEW.created_at = OLD.created_at THEN
    RETURN NEW;
  END IF;
  RAISE EXCEPTION 'Project membership update is not permitted' USING ERRCODE = '42501';
END;
$$;
DROP TRIGGER IF EXISTS project_members_update_guard ON project_members;
CREATE TRIGGER project_members_update_guard BEFORE UPDATE ON project_members
  FOR EACH ROW EXECUTE FUNCTION kolabriva_guard_project_member_update();

ALTER TABLE project_tasks ENABLE ROW LEVEL SECURITY;
ALTER TABLE project_tasks FORCE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS project_tasks_tenant_isolation ON project_tasks;
DROP POLICY IF EXISTS project_tasks_select_members ON project_tasks;
DROP POLICY IF EXISTS project_tasks_insert_members ON project_tasks;
DROP POLICY IF EXISTS project_tasks_update_members ON project_tasks;
CREATE POLICY project_tasks_select_members ON project_tasks FOR SELECT
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND EXISTS (SELECT 1 FROM projects p WHERE p.id = project_tasks.project_id
      AND p.tenant_id = project_tasks.tenant_id
      AND (p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint
        OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.id
          AND pm.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND pm.member_status = 'active'))));
CREATE POLICY project_tasks_insert_members ON project_tasks FOR INSERT
  WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND created_by = NULLIF(current_setting('app.user_id', true), '')::bigint
    AND (assigned_to IS NULL OR EXISTS (
      SELECT 1 FROM project_members assigned_member
      WHERE assigned_member.project_id = project_tasks.project_id
        AND assigned_member.tenant_id = project_tasks.tenant_id
        AND assigned_member.user_id = project_tasks.assigned_to
        AND assigned_member.member_status = 'active'
    ))
    AND EXISTS (SELECT 1 FROM projects p WHERE p.id = project_tasks.project_id
      AND p.tenant_id = project_tasks.tenant_id
      AND (p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint
        OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.id
          AND pm.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND pm.member_status = 'active'))));
CREATE POLICY project_tasks_update_members ON project_tasks FOR UPDATE
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND EXISTS (SELECT 1 FROM projects p WHERE p.id = project_tasks.project_id
      AND p.tenant_id = project_tasks.tenant_id
      AND (p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint
        OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.id
          AND pm.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND pm.member_status = 'active'))))
  WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND EXISTS (SELECT 1 FROM projects p WHERE p.id = project_tasks.project_id
      AND p.tenant_id = project_tasks.tenant_id
      AND (p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint
        OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.id
          AND pm.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND pm.member_status = 'active'))));

CREATE OR REPLACE FUNCTION kolabriva_guard_task_update() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.id <> OLD.id OR NEW.tenant_id <> OLD.tenant_id OR NEW.project_id <> OLD.project_id
    OR NEW.created_by <> OLD.created_by OR NEW.assigned_to IS DISTINCT FROM OLD.assigned_to
    OR NEW.title <> OLD.title OR NEW.details IS DISTINCT FROM OLD.details
    OR NEW.due_at IS DISTINCT FROM OLD.due_at OR NEW.position <> OLD.position
    OR NEW.created_at <> OLD.created_at THEN
    RAISE EXCEPTION 'Task fields can only be edited through the authorized task workflow' USING ERRCODE = '42501';
  END IF;
  RETURN NEW;
END;
$$;
DROP TRIGGER IF EXISTS project_tasks_update_guard ON project_tasks;
CREATE TRIGGER project_tasks_update_guard BEFORE UPDATE ON project_tasks
  FOR EACH ROW EXECUTE FUNCTION kolabriva_guard_task_update();

ALTER TABLE project_comments ENABLE ROW LEVEL SECURITY;
ALTER TABLE project_comments FORCE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS project_comments_tenant_isolation ON project_comments;
DROP POLICY IF EXISTS project_comments_select_members ON project_comments;
DROP POLICY IF EXISTS project_comments_insert_members ON project_comments;
CREATE POLICY project_comments_select_members ON project_comments FOR SELECT
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND EXISTS (SELECT 1 FROM projects p WHERE p.id = project_comments.project_id
      AND p.tenant_id = project_comments.tenant_id
      AND (p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint
        OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.id
          AND pm.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND pm.member_status = 'active'))));
CREATE POLICY project_comments_insert_members ON project_comments FOR INSERT
  WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
    AND EXISTS (SELECT 1 FROM projects p WHERE p.id = project_comments.project_id
      AND p.tenant_id = project_comments.tenant_id
      AND (p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint
        OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.id
          AND pm.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND pm.member_status = 'active'))));

ALTER TABLE user_connections ENABLE ROW LEVEL SECURITY;
ALTER TABLE user_connections FORCE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS user_connections_isolation ON user_connections;
DROP POLICY IF EXISTS user_connections_select ON user_connections;
DROP POLICY IF EXISTS user_connections_insert_requester ON user_connections;
DROP POLICY IF EXISTS user_connections_update_participant ON user_connections;
DROP POLICY IF EXISTS user_connections_update_addressee ON user_connections;
DROP POLICY IF EXISTS user_connections_delete_requester ON user_connections;
CREATE POLICY user_connections_select ON user_connections FOR SELECT
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND (requester_id = NULLIF(current_setting('app.user_id', true), '')::bigint OR addressee_id = NULLIF(current_setting('app.user_id', true), '')::bigint));
CREATE POLICY user_connections_insert_requester ON user_connections FOR INSERT
  WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND requester_id = NULLIF(current_setting('app.user_id', true), '')::bigint
    AND addressee_id <> NULLIF(current_setting('app.user_id', true), '')::bigint
    AND status = 'pending');
CREATE POLICY user_connections_update_addressee ON user_connections FOR UPDATE
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND addressee_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND status = 'pending')
  WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND addressee_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND status = 'accepted');
CREATE POLICY user_connections_delete_requester ON user_connections FOR DELETE
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND requester_id = NULLIF(current_setting('app.user_id', true), '')::bigint);

CREATE OR REPLACE FUNCTION kolabriva_guard_connection_update() RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE current_user_id bigint := NULLIF(current_setting('app.user_id', true), '')::bigint;
BEGIN
  IF NEW.id <> OLD.id OR NEW.tenant_id <> OLD.tenant_id
    OR NEW.requester_id <> OLD.requester_id OR NEW.addressee_id <> OLD.addressee_id
    OR NEW.created_at <> OLD.created_at OR OLD.addressee_id <> current_user_id
    OR OLD.status <> 'pending' OR NEW.status <> 'accepted' THEN
    RAISE EXCEPTION 'Connection update is not permitted' USING ERRCODE = '42501';
  END IF;
  RETURN NEW;
END;
$$;
DROP TRIGGER IF EXISTS user_connections_update_guard ON user_connections;
CREATE TRIGGER user_connections_update_guard BEFORE UPDATE ON user_connections
  FOR EACH ROW EXECUTE FUNCTION kolabriva_guard_connection_update();

ALTER TABLE portfolio_records ENABLE ROW LEVEL SECURITY;
ALTER TABLE portfolio_records FORCE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS portfolio_records_isolation ON portfolio_records;
DROP POLICY IF EXISTS portfolio_records_select_visible ON portfolio_records;
DROP POLICY IF EXISTS portfolio_records_insert_owner_or_project_owner ON portfolio_records;
CREATE POLICY portfolio_records_select_visible ON portfolio_records FOR SELECT
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND (user_id = NULLIF(current_setting('app.user_id', true), '')::bigint OR visibility = 'tenant'));
CREATE POLICY portfolio_records_insert_owner_or_project_owner ON portfolio_records FOR INSERT
  WITH CHECK (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND (
      (user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND verification_status = 'unverified')
      OR (verification_status = 'verified' AND project_id IS NOT NULL AND EXISTS (
        SELECT 1 FROM projects p JOIN project_members pm ON pm.project_id = p.id
        WHERE p.id = portfolio_records.project_id
          AND p.tenant_id = portfolio_records.tenant_id
          AND p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint
          AND p.status = 'completed'
          AND pm.user_id = portfolio_records.user_id
          AND pm.member_status = 'active'
      ))
    )
  );
-- No UPDATE/DELETE policy: self-claimed project records cannot promote themselves to verified.

ALTER TABLE user_notifications ENABLE ROW LEVEL SECURITY;
ALTER TABLE user_notifications FORCE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS notifications_user_isolation ON user_notifications;
DROP POLICY IF EXISTS notifications_select_self ON user_notifications;
DROP POLICY IF EXISTS notifications_insert_authorized ON user_notifications;
DROP POLICY IF EXISTS notifications_update_self ON user_notifications;
CREATE POLICY notifications_select_self ON user_notifications FOR SELECT
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint);
CREATE POLICY notifications_insert_authorized ON user_notifications FOR INSERT
  WITH CHECK (
    tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND (
      user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
      OR (type = 'project_application' AND EXISTS (
        SELECT 1 FROM projects p JOIN project_applications pa ON pa.project_id = p.id
        WHERE p.public_id::text = data->>'project_id'
          AND pa.public_id::text = data->>'application_id'
          AND p.owner_id = user_notifications.user_id
          AND pa.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
      ))
      OR (type = 'connection_request' AND EXISTS (
        SELECT 1 FROM user_connections uc
        WHERE uc.id = NULLIF(data->>'connection_id', '')::bigint
          AND uc.addressee_id = user_notifications.user_id
          AND uc.requester_id = NULLIF(current_setting('app.user_id', true), '')::bigint
      ))
      OR (type = 'connection_accepted' AND EXISTS (
        SELECT 1 FROM user_connections uc
        WHERE uc.id = NULLIF(data->>'connection_id', '')::bigint
          AND uc.requester_id = user_notifications.user_id
          AND uc.addressee_id = NULLIF(current_setting('app.user_id', true), '')::bigint
          AND uc.status = 'accepted'
      ))
      OR (type = 'application_accepted' AND EXISTS (
        SELECT 1 FROM project_applications pa JOIN projects p ON p.id = pa.project_id
        WHERE p.public_id::text = data->>'project_id'
          AND pa.user_id = user_notifications.user_id
          AND p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint
      ))
      OR (type = 'project_invitation' AND EXISTS (
        SELECT 1 FROM projects p JOIN project_members pm ON pm.project_id = p.id
        WHERE p.public_id::text = data->>'project_id'
          AND pm.user_id = user_notifications.user_id AND pm.member_status = 'invited'
          AND p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint
      ))
      OR (type = 'project_invite_accepted' AND EXISTS (
        SELECT 1 FROM projects p JOIN project_members pm ON pm.project_id = p.id
        WHERE p.public_id::text = data->>'project_id'
          AND pm.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
          AND p.owner_id = user_notifications.user_id AND pm.member_status = 'active'
      ))
      OR (type = 'project_completed' AND EXISTS (
        SELECT 1 FROM projects p JOIN project_members pm ON pm.project_id = p.id
        WHERE p.public_id::text = data->>'project_id'
          AND p.owner_id = NULLIF(current_setting('app.user_id', true), '')::bigint
          AND pm.user_id = user_notifications.user_id
          AND pm.member_status = 'active'
          AND p.status = 'completed'
      ))
    )
  );
CREATE POLICY notifications_update_self ON user_notifications FOR UPDATE
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint)
  WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint);
CREATE OR REPLACE FUNCTION kolabriva_guard_notification_update() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.id <> OLD.id OR NEW.tenant_id <> OLD.tenant_id OR NEW.user_id <> OLD.user_id
    OR NEW.type <> OLD.type OR NEW.title <> OLD.title OR NEW.body <> OLD.body
    OR NEW.data <> OLD.data OR NEW.created_at <> OLD.created_at THEN
    RAISE EXCEPTION 'Only notification read state can be updated' USING ERRCODE = '42501';
  END IF;
  RETURN NEW;
END;
$$;
DROP TRIGGER IF EXISTS notifications_update_guard ON user_notifications;
CREATE TRIGGER notifications_update_guard BEFORE UPDATE ON user_notifications
  FOR EACH ROW EXECUTE FUNCTION kolabriva_guard_notification_update();

ALTER TABLE ai_conversations ENABLE ROW LEVEL SECURITY;
ALTER TABLE ai_conversations FORCE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS ai_conversations_user_isolation ON ai_conversations;
DROP POLICY IF EXISTS ai_conversations_select_owner ON ai_conversations;
DROP POLICY IF EXISTS ai_conversations_insert_owner ON ai_conversations;
DROP POLICY IF EXISTS ai_conversations_update_owner ON ai_conversations;
CREATE POLICY ai_conversations_select_owner ON ai_conversations FOR SELECT
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint);
CREATE POLICY ai_conversations_insert_owner ON ai_conversations FOR INSERT
  WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint);
CREATE POLICY ai_conversations_update_owner ON ai_conversations FOR UPDATE
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint)
  WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint);
CREATE OR REPLACE FUNCTION kolabriva_guard_ai_conversation_update() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.id <> OLD.id OR NEW.public_id <> OLD.public_id OR NEW.tenant_id <> OLD.tenant_id
    OR NEW.user_id <> OLD.user_id OR NEW.title <> OLD.title OR NEW.created_at <> OLD.created_at THEN
    RAISE EXCEPTION 'AI conversation identity fields are immutable' USING ERRCODE = '42501';
  END IF;
  RETURN NEW;
END;
$$;
DROP TRIGGER IF EXISTS ai_conversations_update_guard ON ai_conversations;
CREATE TRIGGER ai_conversations_update_guard BEFORE UPDATE ON ai_conversations
  FOR EACH ROW EXECUTE FUNCTION kolabriva_guard_ai_conversation_update();

ALTER TABLE ai_messages ENABLE ROW LEVEL SECURITY;
ALTER TABLE ai_messages FORCE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS ai_messages_user_isolation ON ai_messages;
DROP POLICY IF EXISTS ai_messages_select_owner ON ai_messages;
DROP POLICY IF EXISTS ai_messages_insert_owner ON ai_messages;
CREATE POLICY ai_messages_select_owner ON ai_messages FOR SELECT
  USING (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint);
CREATE POLICY ai_messages_insert_owner ON ai_messages FOR INSERT
  WITH CHECK (tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
    AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
    AND EXISTS (SELECT 1 FROM ai_conversations c WHERE c.id = ai_messages.conversation_id
      AND c.tenant_id = ai_messages.tenant_id AND c.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint));
-- No UPDATE/DELETE policy for chat messages: conversation history is append-only.
