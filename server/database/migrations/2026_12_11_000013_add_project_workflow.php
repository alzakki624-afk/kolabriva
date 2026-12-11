<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $schema = Schema::connection('pgsql_migrator');
        $schema->create('project_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained();
            $table->foreignId('actor_id')->constrained('users');
            $table->string('stage', 24);
            $table->text('note')->nullable();
            $table->text('evidence_url')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['project_id','id']);
        });
        $schema->table('portfolio_records', function (Blueprint $table) {
            $table->string('project_role',40)->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users');
        });
        DB::connection('pgsql_migrator')->unprepared(<<<'SQL'
            CREATE POLICY projects_cancelled_read ON projects FOR SELECT USING (
                status='cancelled' AND tenant_id=NULLIF(current_setting('app.tenant_id',true),'')::bigint
                AND EXISTS (SELECT 1 FROM tenant_memberships m WHERE m.tenant_id=projects.tenant_id
                AND m.user_id=NULLIF(current_setting('app.user_id',true),'')::bigint AND m.status='active')
            );
            CREATE POLICY members_cancelled_read ON project_members FOR SELECT USING (
                tenant_id=NULLIF(current_setting('app.tenant_id',true),'')::bigint
                AND EXISTS (SELECT 1 FROM projects p WHERE p.id=project_members.project_id AND p.status='cancelled')
            );
            ALTER TABLE project_events ENABLE ROW LEVEL SECURITY;
            ALTER TABLE project_events FORCE ROW LEVEL SECURITY;
            CREATE POLICY project_event_read ON project_events FOR SELECT USING (
                tenant_id=NULLIF(current_setting('app.tenant_id',true),'')::bigint
                AND EXISTS (SELECT 1 FROM project_members m WHERE m.project_id=project_events.project_id
                    AND m.user_id=NULLIF(current_setting('app.user_id',true),'')::bigint AND m.member_status='active')
            );
            CREATE POLICY project_event_write ON project_events FOR INSERT WITH CHECK (
                actor_id=NULLIF(current_setting('app.user_id',true),'')::bigint AND tenant_id=NULLIF(current_setting('app.tenant_id',true),'')::bigint
                AND EXISTS (SELECT 1 FROM projects p WHERE p.id=project_events.project_id AND p.tenant_id=project_events.tenant_id
                    AND (p.owner_id=project_events.actor_id OR (project_events.stage='submitted' AND p.status='in_progress'
                    AND EXISTS (SELECT 1 FROM project_members m WHERE m.project_id=p.id AND m.user_id=project_events.actor_id AND m.member_status='active'))))
            );
        SQL);
    }

    public function down(): void
    {
        DB::connection('pgsql_migrator')->unprepared('DROP POLICY projects_cancelled_read ON projects; DROP POLICY members_cancelled_read ON project_members;');
        $schema = Schema::connection('pgsql_migrator');
        $schema->drop('project_events');
        $schema->table('portfolio_records', fn (Blueprint $table) => $table->dropColumn(['project_role','started_at','confirmed_by']));
    }
};
