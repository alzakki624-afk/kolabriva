<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const PUBLIC_SCOPE = "status='published' AND tenant_id = nullif(current_setting('app.public_cms_tenant',true),'')::bigint
        AND EXISTS (SELECT 1 FROM tenants WHERE id = cms_content.tenant_id AND status = 'active')";

    public function up(): void
    {
        $db = DB::connection('pgsql_migrator');
        $db->unprepared("ALTER POLICY landing_content ON cms_content USING (".self::PUBLIC_SCOPE." AND slot NOT LIKE 'workspace-%')");
        $db->unprepared(<<<'SQL'
            CREATE POLICY campus_content ON cms_content FOR SELECT USING (
                status='published' AND kind='section' AND slot LIKE 'workspace-%'
                AND tenant_id=nullif(current_setting('app.tenant_id',true),'')::bigint
                AND EXISTS (SELECT 1 FROM tenant_memberships m JOIN users u ON u.id=m.user_id JOIN tenants t ON t.id=m.tenant_id
                    WHERE m.tenant_id=cms_content.tenant_id AND m.user_id=nullif(current_setting('app.user_id',true),'')::bigint
                    AND m.status='active' AND t.status='active' AND NOT u.is_suspended));
            SQL);
    }

    public function down(): void
    {
        $db = DB::connection('pgsql_migrator');
        $db->unprepared('DROP POLICY campus_content ON cms_content');
        $db->unprepared('ALTER POLICY landing_content ON cms_content USING ('.self::PUBLIC_SCOPE.')');
    }
};
