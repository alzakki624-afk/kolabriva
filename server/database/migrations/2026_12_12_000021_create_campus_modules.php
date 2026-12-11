<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $db = DB::connection('pgsql_migrator');
        $runtime = '"'.str_replace('"', '""', config('database.connections.pgsql.username')).'"';
        $db->unprepared(<<<SQL
            CREATE TABLE campus_modules (
                tenant_id bigint NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
                module_key varchar(30) NOT NULL,
                title varchar(72) NOT NULL,
                description varchar(350) NOT NULL DEFAULT '',
                position smallint NOT NULL CHECK (position BETWEEN 0 AND 999),
                state varchar(10) NOT NULL CHECK (state IN ('active', 'hidden', 'removed')),
                PRIMARY KEY (tenant_id, module_key)
            );
            ALTER TABLE campus_modules ENABLE ROW LEVEL SECURITY;
            ALTER TABLE campus_modules FORCE ROW LEVEL SECURITY;
            GRANT SELECT, INSERT, UPDATE, DELETE ON campus_modules TO {$runtime};
            CREATE POLICY member_reads_modules ON campus_modules FOR SELECT TO {$runtime} USING (
                tenant_id = nullif(current_setting('app.tenant_id',true),'')::bigint
                AND EXISTS (SELECT 1 FROM tenant_memberships m JOIN tenants t ON t.id = m.tenant_id
                    WHERE m.tenant_id = campus_modules.tenant_id AND t.status = 'active' AND m.status = 'active'
                    AND m.user_id = nullif(current_setting('app.user_id',true),'')::bigint)
            );
            CREATE POLICY operator_manages_modules ON campus_modules FOR ALL TO {$runtime}
                USING (kolabriva_admin_access(tenant_id)) WITH CHECK (kolabriva_admin_access(tenant_id));
            CREATE POLICY shared_work_checks_portfolio_module ON campus_modules FOR SELECT TO {$runtime} USING (
                module_key='portfolio' AND nullif(current_setting('app.portfolio_share',true),'') IS NOT NULL
                AND EXISTS (SELECT 1 FROM portfolio_records p WHERE p.tenant_id=campus_modules.tenant_id
                    AND p.visibility='link' AND p.share_digest=current_setting('app.portfolio_share',true))
            );
            SQL);
    }

    public function down(): void
    {
        DB::connection('pgsql_migrator')->statement('DROP TABLE campus_modules');
    }
};
