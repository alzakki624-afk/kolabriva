<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $db = DB::connection('pgsql_migrator');
        $case = <<<'SQL'
            EXISTS (SELECT 1 FROM account_closure_requests c WHERE c.user_id = feature_records.user_id
                AND c.tenant_id = feature_records.tenant_id AND c.status IN ('pending','retained')
                AND c.public_id::text = current_setting('app.closure_ref',true))
            SQL;
        foreach (['SELECT','DELETE'] as $command) {
            $db->unprepared("CREATE POLICY closure_records_{$command} ON feature_records
                FOR {$command} TO CURRENT_USER USING ({$case})");
        }
        $runtime = '"'.str_replace('"', '""', config('database.connections.pgsql.username')).'"';
        $db->unprepared("CREATE POLICY site_admin_review_receipt ON user_notifications FOR INSERT TO {$runtime}
            WITH CHECK (type='report_review' AND kolabriva_admin_access(tenant_id)
                AND EXISTS (SELECT 1 FROM user_reports r WHERE r.public_id::text = user_notifications.data->>'report_id'
                    AND r.tenant_id = user_notifications.tenant_id AND r.reporter_id = user_notifications.user_id
                    AND r.status IN ('reviewing','resolved','dismissed') AND r.note = user_notifications.body))");
    }

    public function down(): void
    {
        DB::connection('pgsql_migrator')->unprepared('DROP POLICY site_admin_review_receipt ON user_notifications;
            DROP POLICY closure_records_select ON feature_records;
            DROP POLICY closure_records_delete ON feature_records');
    }
};
