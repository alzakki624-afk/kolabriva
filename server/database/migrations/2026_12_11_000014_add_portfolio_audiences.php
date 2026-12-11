<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::connection('pgsql_migrator')->table('portfolio_records', function (Blueprint $t) {
            $t->char('share_digest',64)->nullable()->unique();
            $t->text('share_secret')->nullable();
        });
        DB::connection('pgsql_migrator')->unprepared(<<<'SQL'
            CREATE POLICY portfolio_read_connections ON portfolio_records FOR SELECT USING (
                visibility='connections' AND tenant_id=NULLIF(current_setting('app.tenant_id',true),'')::bigint
                AND EXISTS (SELECT 1 FROM user_connections c WHERE c.tenant_id=portfolio_records.tenant_id AND c.status='accepted'
                    AND ((c.requester_id=portfolio_records.user_id AND c.addressee_id=NULLIF(current_setting('app.user_id',true),'')::bigint)
                      OR (c.addressee_id=portfolio_records.user_id AND c.requester_id=NULLIF(current_setting('app.user_id',true),'')::bigint)))
            );
            CREATE POLICY portfolio_read_share ON portfolio_records FOR SELECT USING (
                visibility='link' AND share_digest=NULLIF(current_setting('app.portfolio_share',true),'')
                AND EXISTS (SELECT 1 FROM users u JOIN tenants t ON t.id=u.current_tenant_id
                  WHERE u.id=portfolio_records.user_id AND t.id=portfolio_records.tenant_id AND t.status='active'
                  AND u.email_verified_at IS NOT NULL AND NOT u.is_suspended)
            );
            ALTER POLICY portfolio_update_visibility ON portfolio_records WITH CHECK (
                tenant_id=NULLIF(current_setting('app.tenant_id',true),'')::bigint AND user_id=NULLIF(current_setting('app.user_id',true),'')::bigint
                AND visibility IN ('private','tenant','connections','link')
            );
            ALTER TABLE portfolio_records ADD CONSTRAINT portfolio_share_visibility CHECK (
                (visibility='link' AND share_digest IS NOT NULL AND share_secret IS NOT NULL)
                OR (visibility<>'link' AND share_digest IS NULL AND share_secret IS NULL)
            );
            CREATE OR REPLACE FUNCTION kolabriva_visibility_only() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF (to_jsonb(NEW) - ARRAY['visibility','updated_at','share_digest','share_secret']) <>
                   (to_jsonb(OLD) - ARRAY['visibility','updated_at','share_digest','share_secret']) THEN
                    RAISE EXCEPTION 'Only portfolio sharing settings can change' USING ERRCODE='42501';
                END IF;
                RETURN NEW;
            END;
            $$;
        SQL);
    }

    public function down(): void
    {
        $db = DB::connection('pgsql_migrator');
        $db->unprepared(<<<'SQL'
            DROP POLICY portfolio_read_connections ON portfolio_records;
            DROP POLICY portfolio_read_share ON portfolio_records;
            ALTER TABLE portfolio_records NO FORCE ROW LEVEL SECURITY;
            UPDATE portfolio_records SET visibility='private',share_digest=NULL,share_secret=NULL WHERE visibility IN ('link','connections');
            ALTER TABLE portfolio_records FORCE ROW LEVEL SECURITY;
            ALTER TABLE portfolio_records DROP CONSTRAINT portfolio_share_visibility;
            ALTER POLICY portfolio_update_visibility ON portfolio_records WITH CHECK (
                tenant_id=NULLIF(current_setting('app.tenant_id',true),'')::bigint AND user_id=NULLIF(current_setting('app.user_id',true),'')::bigint
                AND visibility IN ('private','tenant')
            );
        SQL);
        Schema::connection('pgsql_migrator')->table('portfolio_records',fn (Blueprint $t) => $t->dropColumn(['share_digest','share_secret']));
    }
};
