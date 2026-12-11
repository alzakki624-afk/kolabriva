<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $db = DB::connection('pgsql_migrator');
        foreach (['removed_memberships' => 'DELETE', 'user_profiles' => 'SELECT'] as $table => $action) {
            $db->unprepared("CREATE POLICY closure_for_removed_member ON {$table} FOR {$action} TO CURRENT_USER USING (
                user_id = nullif(current_setting('app.user_id',true),'')::bigint
                AND tenant_id = nullif(current_setting('app.tenant_id',true),'')::bigint
                AND EXISTS (SELECT 1 FROM account_closure_requests c WHERE c.user_id={$table}.user_id
                    AND c.tenant_id={$table}.tenant_id AND c.status IN ('pending','retained')
                    AND c.public_id::text=current_setting('app.closure_ref',true)))");
        }
    }

    public function down(): void
    {
        DB::connection('pgsql_migrator')->unprepared('DROP POLICY closure_for_removed_member ON removed_memberships;
            DROP POLICY closure_for_removed_member ON user_profiles');
    }
};
