<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $db = DB::connection('pgsql_migrator');
        $db->unprepared(<<<'SQL'
            DROP POLICY user_profiles_tenant_isolation ON user_profiles;
            CREATE POLICY user_profiles_read ON user_profiles FOR SELECT USING (
                tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
                AND (visibility = 'tenant' OR user_id = NULLIF(current_setting('app.user_id', true), '')::bigint)
                AND EXISTS (SELECT 1 FROM tenant_memberships tm WHERE tm.tenant_id = user_profiles.tenant_id
                    AND tm.user_id = NULLIF(current_setting('app.user_id', true), '')::bigint AND tm.status = 'active')
            );
            CREATE POLICY user_profiles_create_self ON user_profiles FOR INSERT WITH CHECK (
                tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
                AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
            );
            CREATE POLICY user_profiles_update_self ON user_profiles FOR UPDATE USING (
                tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
                AND user_id = NULLIF(current_setting('app.user_id', true), '')::bigint
            );
            DROP POLICY user_connections_delete_requester ON user_connections;
            CREATE POLICY user_connections_delete_participant ON user_connections FOR DELETE USING (
                tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint
                AND NULLIF(current_setting('app.user_id', true), '')::bigint IN (requester_id, addressee_id)
            );
            ALTER TABLE portfolio_records ALTER COLUMN evidence_url TYPE text;
            ALTER TABLE user_profiles ALTER COLUMN avatar_url TYPE text;
        SQL);
    }

    public function down(): void
    {
        $db = DB::connection('pgsql_migrator');
        $db->unprepared(<<<'SQL'
            DROP POLICY user_profiles_read ON user_profiles;
            DROP POLICY user_profiles_create_self ON user_profiles;
            DROP POLICY user_profiles_update_self ON user_profiles;
            DROP POLICY user_connections_delete_participant ON user_connections;
        SQL);
        $db->unprepared(file_get_contents(database_path('sql/enable_rls.sql')));
        // Keep URL columns wide so rollback preserves links already saved.
    }
};
