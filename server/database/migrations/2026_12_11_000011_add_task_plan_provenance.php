<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::connection('pgsql_migrator')->table('project_tasks', function (Blueprint $t) {
            $t->uuid('ai_plan_id')->nullable();
            $t->unsignedSmallInteger('ai_plan_slot')->nullable();
            $t->char('ai_plan_digest', 64)->nullable();
            $t->jsonb('planning_notes')->nullable();
            $t->unique(['ai_plan_id', 'ai_plan_slot']);
        });
        DB::connection('pgsql_migrator')->unprepared(<<<'SQL'
            CREATE FUNCTION kolabriva_guard_plan_fields() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF ROW(NEW.ai_plan_id, NEW.ai_plan_slot, NEW.ai_plan_digest, NEW.planning_notes)
                    IS DISTINCT FROM ROW(OLD.ai_plan_id, OLD.ai_plan_slot, OLD.ai_plan_digest, OLD.planning_notes) THEN
                    RAISE EXCEPTION 'Approved task planning fields are immutable' USING ERRCODE='42501';
                END IF;
                RETURN NEW;
            END;
            $$;
            CREATE TRIGGER guard_plan_fields BEFORE UPDATE ON project_tasks FOR EACH ROW EXECUTE FUNCTION kolabriva_guard_plan_fields();
        SQL);
    }

    public function down(): void
    {
        DB::connection('pgsql_migrator')->statement('DROP FUNCTION kolabriva_guard_plan_fields() CASCADE');
        Schema::connection('pgsql_migrator')->table('project_tasks', fn (Blueprint $t) =>
            $t->dropColumn(['ai_plan_id', 'ai_plan_slot', 'ai_plan_digest', 'planning_notes']));
    }
};
