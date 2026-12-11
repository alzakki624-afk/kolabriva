<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::connection('pgsql_migrator')->unprepared(file_get_contents(database_path('sql/enable_rls.sql')));
    }

    public function down(): void
    {
        foreach (['ai_messages','ai_conversations','user_notifications','user_profiles','portfolio_records','user_connections','project_comments','project_tasks','project_members','project_applications','projects','tenant_memberships'] as $table) {
            DB::connection('pgsql_migrator')->statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }
        DB::connection('pgsql_migrator')->unprepared('DROP FUNCTION IF EXISTS kolabriva_guard_project_identity(), kolabriva_guard_application_update(), kolabriva_guard_project_member_update(), kolabriva_guard_task_update(), kolabriva_guard_connection_update(), kolabriva_guard_notification_update(), kolabriva_guard_ai_conversation_update() CASCADE');
    }
};
