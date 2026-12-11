<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $runtime = '"'.str_replace('"', '""', config('database.connections.pgsql.username')).'"';
        DB::connection('pgsql_migrator')->unprepared(<<<SQL
            CREATE TABLE campus_feature_covers (
                image_version uuid PRIMARY KEY,
                tenant_id bigint NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
                feature_id uuid,
                module_key varchar(30),
                image_alt_text varchar(250),
                jpeg bytea NOT NULL CHECK (octet_length(jpeg) BETWEEN 1 AND 4194304),
                CHECK (num_nonnulls(feature_id,module_key)=1),
                UNIQUE (tenant_id,feature_id), UNIQUE (tenant_id,module_key),
                FOREIGN KEY (tenant_id,feature_id) REFERENCES custom_features(tenant_id,public_id) ON DELETE CASCADE,
                FOREIGN KEY (tenant_id,module_key) REFERENCES campus_modules(tenant_id,module_key) ON DELETE CASCADE
            );
            ALTER TABLE campus_feature_covers ENABLE ROW LEVEL SECURITY;
            ALTER TABLE campus_feature_covers FORCE ROW LEVEL SECURITY;
            GRANT SELECT, INSERT, UPDATE, DELETE ON campus_feature_covers TO {$runtime};
            CREATE POLICY cover_admin ON campus_feature_covers FOR ALL TO {$runtime}
                USING (kolabriva_admin_access(tenant_id)) WITH CHECK (kolabriva_admin_access(tenant_id));
            CREATE POLICY cover_members ON campus_feature_covers FOR SELECT TO {$runtime} USING (
                tenant_id = nullif(current_setting('app.tenant_id',true),'')::bigint
                AND EXISTS (SELECT 1 FROM tenant_memberships m JOIN tenants t ON t.id=m.tenant_id
                    WHERE m.tenant_id=campus_feature_covers.tenant_id AND m.status='active' AND t.status='active'
                    AND m.user_id=nullif(current_setting('app.user_id',true),'')::bigint)
                AND (
                    EXISTS (SELECT 1 FROM campus_modules m WHERE m.tenant_id=campus_feature_covers.tenant_id
                        AND m.module_key=campus_feature_covers.module_key AND m.state='active')
                    OR (EXISTS (SELECT 1 FROM custom_features f WHERE f.tenant_id=campus_feature_covers.tenant_id
                            AND f.public_id=campus_feature_covers.feature_id AND f.status='published')
                        AND NOT EXISTS (SELECT 1 FROM campus_modules m WHERE m.tenant_id=campus_feature_covers.tenant_id
                            AND m.module_key='features' AND m.state<>'active'))
                )
            );
            SQL);
    }

    public function down(): void
    {
        DB::connection('pgsql_migrator')->statement('DROP TABLE campus_feature_covers');
    }
};
