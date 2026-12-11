<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERSONAL_TABLES = ['user_profiles', 'user_notifications', 'appearance_preferences', 'ai_conversations'];

    public function up(): void
    {
        Schema::connection('pgsql_migrator')->create('account_closure_requests', function (Blueprint $table) {
            $table->uuid('public_id')->primary();
            $table->foreignId('tenant_id')->constrained();
            $table->foreignId('user_id')->unique()->constrained();
            $table->string('status', 16)->default('pending');
            $table->jsonb('dispositions')->default('[]');
            $table->timestampTz('requested_at')->useCurrent();
            $table->index(['status', 'requested_at']);
        });
        $db = DB::connection('pgsql_migrator');
        $db->unprepared(<<<'SQL'
            ALTER TABLE account_closure_requests ADD CHECK (status IN ('pending','retained','anonymized'));
            ALTER TABLE account_closure_requests ENABLE ROW LEVEL SECURITY;
            ALTER TABLE account_closure_requests FORCE ROW LEVEL SECURITY;
            CREATE POLICY submit_own_closure ON account_closure_requests FOR INSERT WITH CHECK (
                user_id = nullif(current_setting('app.user_id', true),'')::bigint
                AND tenant_id = nullif(current_setting('app.tenant_id', true),'')::bigint
                AND status = 'pending' AND dispositions = '[]'::jsonb
            );
            CREATE POLICY inspect_closure ON account_closure_requests FOR SELECT TO CURRENT_USER USING (true);
            CREATE POLICY update_closure ON account_closure_requests FOR UPDATE TO CURRENT_USER USING (true);
        SQL);
        // CURRENT_USER is the deployment's migration role. HTTP connections cannot use these policies.
        foreach (self::PERSONAL_TABLES as $table) {
            $db->unprepared("CREATE POLICY closure_personal_delete ON {$table} FOR DELETE TO CURRENT_USER USING (
                EXISTS (SELECT 1 FROM account_closure_requests c WHERE c.user_id = {$table}.user_id
                    AND c.tenant_id = {$table}.tenant_id AND c.status IN ('pending','retained')
                    AND c.public_id::text = current_setting('app.closure_ref',true))
            )");
        }
    }

    public function down(): void
    {
        foreach (self::PERSONAL_TABLES as $table) {
            DB::connection('pgsql_migrator')->statement("DROP POLICY IF EXISTS closure_personal_delete ON {$table}");
        }
        Schema::connection('pgsql_migrator')->dropIfExists('account_closure_requests');
    }
};
