<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $runtime = '"'.str_replace('"', '""', config('database.connections.pgsql.username')).'"';
        $sql = file_get_contents(database_path('sql/campus_media_and_memberships.sql'));
        DB::connection('pgsql_migrator')->unprepared(str_replace('__RUNTIME__', $runtime, $sql));
    }

    public function down(): void
    {
        DB::connection('pgsql_migrator')->unprepared(<<<'SQL'
            DROP POLICY enrollment_requires_restoration ON tenant_memberships;
            DROP POLICY site_admin_remove ON tenant_memberships;
            DROP POLICY current_member_directory ON user_profiles;
            DROP FUNCTION kolabriva_membership_removed(bigint,bigint);
            DROP TABLE removed_memberships, campus_media;
            ALTER TABLE cms_content DROP COLUMN image_alt_text;
            SQL);
    }
};
