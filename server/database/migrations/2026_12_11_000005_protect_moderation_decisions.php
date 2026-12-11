<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::connection('pgsql_migrator')->unprepared(<<<'SQL'
            CREATE FUNCTION kolabriva_review_fields_only() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.reporter_id = NULLIF(current_setting('app.user_id', true), '')::bigint OR
                    (to_jsonb(NEW) - ARRAY['status','note','updated_at']) <> (to_jsonb(OLD) - ARRAY['status','note','updated_at']) THEN
                    RAISE EXCEPTION 'Report review must preserve original evidence and have an independent reviewer' USING ERRCODE='42501';
                END IF;
                RETURN NEW;
            END;
            $$;
            CREATE TRIGGER report_fields_guard BEFORE UPDATE ON user_reports FOR EACH ROW EXECUTE FUNCTION kolabriva_review_fields_only();

            CREATE POLICY no_blocked_connection ON user_connections AS RESTRICTIVE FOR INSERT WITH CHECK (
                NOT EXISTS (SELECT 1 FROM user_blocks b WHERE b.tenant_id = user_connections.tenant_id AND (
                    (b.blocker_id = requester_id AND b.blocked_id = addressee_id) OR
                    (b.blocker_id = addressee_id AND b.blocked_id = requester_id)))
            );
        SQL);
    }

    public function down(): void
    {
        DB::connection('pgsql_migrator')->unprepared(<<<'SQL'
            DROP POLICY no_blocked_connection ON user_connections;
            DROP FUNCTION kolabriva_review_fields_only() CASCADE;
        SQL);
    }
};
