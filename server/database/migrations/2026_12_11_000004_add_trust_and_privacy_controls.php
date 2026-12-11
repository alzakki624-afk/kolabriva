<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $schema = Schema::connection('pgsql_migrator');
        $schema->table('users', function (Blueprint $table) {
            $table->timestampTz('terms_accepted_at')->nullable();
            $table->string('terms_version', 24)->nullable();
        });
        $schema->create('user_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('blocker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['tenant_id', 'blocker_id', 'blocked_id']);
            $table->index(['tenant_id', 'blocked_id']);
        });
        $schema->create('user_reports', function (Blueprint $table) {
            $table->uuid('public_id')->primary();
            $table->foreignId('tenant_id')->constrained();
            $table->foreignId('reporter_id')->constrained('users');
            $table->string('target_type', 20);
            $table->string('target_id', 64);
            $table->string('reason', 32);
            $table->text('details')->nullable();
            $table->string('status', 24)->default('received');
            $table->text('note')->nullable();
            $table->timestampsTz();
            $table->index(['tenant_id', 'status', 'created_at']);
            $table->index(['tenant_id', 'reporter_id', 'created_at']);
        });
        $schema->create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained();
            $table->foreignId('actor_id')->nullable()->constrained('users');
            $table->string('event', 80);
            $table->string('subject', 80)->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['tenant_id', 'created_at']);
        });
        DB::connection('pgsql_migrator')->unprepared(file_get_contents(database_path('sql/trust_policies.sql')));
    }

    public function down(): void
    {
        $db = DB::connection('pgsql_migrator');
        $db->unprepared(<<<'SQL'
            DROP POLICY notifications_decision ON user_notifications;
            DROP POLICY member_decline_invitation ON project_members;
            DROP POLICY portfolio_update_visibility ON portfolio_records;
            DROP POLICY ai_conversations_delete_self ON ai_conversations;
            DROP POLICY tenant_membership_operator ON tenant_memberships;
            DROP FUNCTION kolabriva_membership_decision(), kolabriva_application_decision(), kolabriva_visibility_only() CASCADE;
            CREATE TRIGGER project_members_update_guard BEFORE UPDATE ON project_members FOR EACH ROW EXECUTE FUNCTION kolabriva_guard_project_member_update();
            CREATE TRIGGER project_applications_update_guard BEFORE UPDATE ON project_applications FOR EACH ROW EXECUTE FUNCTION kolabriva_guard_application_update();
            DROP FUNCTION kolabriva_is_moderator() CASCADE;
        SQL);
        $schema = Schema::connection('pgsql_migrator');
        foreach (['audit_logs', 'user_reports', 'user_blocks'] as $table) {
            $schema->drop($table);
        }
        $schema->table('users', fn (Blueprint $table) => $table->dropColumn(['terms_accepted_at', 'terms_version']));
    }
};
