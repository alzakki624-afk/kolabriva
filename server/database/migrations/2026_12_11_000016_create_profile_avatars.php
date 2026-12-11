<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::connection('pgsql_migrator')->unprepared(<<<'SQL'
            CREATE TABLE profile_avatars (
                profile_id bigint PRIMARY KEY REFERENCES user_profiles(id) ON DELETE CASCADE,
                public_id uuid NOT NULL UNIQUE,
                jpeg bytea NOT NULL CHECK (octet_length(jpeg) BETWEEN 1 AND 524288)
            );
            ALTER TABLE profile_avatars ENABLE ROW LEVEL SECURITY;
            ALTER TABLE profile_avatars FORCE ROW LEVEL SECURITY;

            CREATE POLICY profile_relationship_visibility ON user_profiles AS RESTRICTIVE FOR SELECT USING (
                user_id = nullif(current_setting('app.user_id', true), '')::bigint OR (
                    EXISTS (SELECT 1 FROM users u WHERE u.id = user_profiles.user_id AND NOT u.is_suspended)
                    AND NOT EXISTS (
                        SELECT 1 FROM user_blocks b WHERE b.tenant_id = user_profiles.tenant_id
                        AND ((b.blocker_id = nullif(current_setting('app.user_id', true), '')::bigint AND b.blocked_id = user_profiles.user_id)
                          OR (b.blocked_id = nullif(current_setting('app.user_id', true), '')::bigint AND b.blocker_id = user_profiles.user_id))
                    )
                )
            );
            CREATE POLICY avatar_visible_profile ON profile_avatars FOR SELECT USING (
                EXISTS (SELECT 1 FROM user_profiles p WHERE p.id = profile_id)
            );
            CREATE POLICY avatar_owner ON profile_avatars FOR ALL USING (
                EXISTS (SELECT 1 FROM user_profiles p WHERE p.id = profile_id
                    AND p.tenant_id = nullif(current_setting('app.tenant_id', true), '')::bigint
                    AND p.user_id = nullif(current_setting('app.user_id', true), '')::bigint)
            );
            SQL);
    }

    public function down(): void
    {
        DB::connection('pgsql_migrator')->unprepared(<<<'SQL'
            DROP TABLE profile_avatars;
            DROP POLICY profile_relationship_visibility ON user_profiles;
            SQL);
    }
};
