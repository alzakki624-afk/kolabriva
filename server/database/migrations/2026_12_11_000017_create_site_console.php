<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const MANAGED = ['projects','project_tasks','project_comments','project_members','project_events',
        'portfolio_records','user_profiles','cms_content','custom_features','feature_records'];

    public function up(): void
    {
        $db = DB::connection('pgsql_migrator');
        $runtime = '"'.str_replace('"', '""', config('database.connections.pgsql.username')).'"';
        $db->unprepared(str_replace('__RUNTIME__', $runtime, file_get_contents(database_path('sql/site_console.sql'))));
        foreach (self::MANAGED as $table) {
            $db->unprepared("CREATE POLICY site_admin_manage ON {$table} FOR ALL TO {$runtime}
                USING (kolabriva_admin_access(tenant_id)) WITH CHECK (kolabriva_admin_access(tenant_id))");
        }
    }

    public function down(): void
    {
        $db = DB::connection('pgsql_migrator');
        foreach (self::MANAGED as $table) {
            $db->unprepared("DROP POLICY site_admin_manage ON {$table}");
        }
        foreach (['tenant_memberships' => ['site_admin_list','site_admin_insert','site_admin_update','provision_site_admin'],
            'audit_logs' => ['site_admin_audit','provision_site_admin_audit'], 'user_reports' => ['site_admin_review','site_admin_read']] as $table => $policies) {
            foreach ($policies as $policy) $db->unprepared("DROP POLICY {$policy} ON {$table}");
        }
        $db->unprepared(<<<'SQL'
            DROP TRIGGER portfolio_operator_fields ON portfolio_records;
            DROP TRIGGER task_operator_fields ON project_tasks;
            DROP TRIGGER portfolio_visibility ON portfolio_records;
            CREATE TRIGGER portfolio_visibility BEFORE UPDATE ON portfolio_records FOR EACH ROW EXECUTE FUNCTION kolabriva_visibility_only();
            DROP TRIGGER project_tasks_update_guard ON project_tasks;
            CREATE TRIGGER project_tasks_update_guard BEFORE UPDATE ON project_tasks FOR EACH ROW EXECUTE FUNCTION kolabriva_guard_task_update();
            DROP FUNCTION kolabriva_admin_edit_fields();
            DROP TABLE feature_records, custom_features, cms_content;
            DROP FUNCTION kolabriva_admin_access(bigint);
            SQL);
    }
};
