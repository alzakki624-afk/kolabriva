<?php

namespace Tests\Feature;

use App\Infrastructure\Database\FpmPostgresConnector;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Tests\TestCase;

class PostgresRlsIsolationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_runtime_catalog_enforces_tenant_isolation_and_limits_global_access(): void
    {
        $db = DB::connection('pgsql');
        $db->transaction(function () use ($db) {
            $db->statement('SET TRANSACTION READ ONLY');
            $role = $db->selectOne(<<<'SQL'
                SELECT current_user AS runtime,
                       rolsuper OR rolbypassrls OR rolcreaterole OR rolcreatedb OR rolreplication AS privileged,
                       has_schema_privilege(current_user, 'public', 'CREATE') AS can_create,
                       pg_has_role(current_user, ?, 'MEMBER') AS inherits_migrator
                FROM pg_roles WHERE rolname = current_user
                SQL, [config('database.connections.pgsql_migrator.username')]);
            $this->assertSame(config('database.connections.pgsql.username'), $role->runtime);
            $this->assertFalse($role->privileged || $role->can_create || $role->inherits_migrator);

            $tables = $db->select(<<<'SQL'
                SELECT c.relname, pg_get_userbyid(c.relowner) AS owner, c.relrowsecurity, c.relforcerowsecurity,
                       c.relname = 'profile_avatars' OR EXISTS (SELECT 1 FROM pg_attribute a WHERE a.attrelid = c.oid
                               AND a.attname = 'tenant_id' AND NOT a.attisdropped) AS tenant_scoped
                FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
                WHERE n.nspname = 'public' AND c.relkind IN ('r', 'p') ORDER BY c.relname
                SQL);
            $globalTables = [];
            foreach ($tables as $table) {
                $this->assertSame(config('database.connections.pgsql_migrator.username'), $table->owner, $table->relname);
                if ($table->tenant_scoped) {
                    $this->assertTrue($table->relrowsecurity && $table->relforcerowsecurity, $table->relname);
                } else {
                    $globalTables[] = $table->relname;
                }
            }
            $this->assertSame([
                'cache', 'cache_locks', 'failed_jobs', 'jobs', 'migrations',
                'password_reset_tokens', 'sessions', 'tenants', 'users',
            ], $globalTables);
            $acl = $db->selectOne(<<<'SQL'
                SELECT has_table_privilege('migrations', 'SELECT,INSERT,UPDATE,DELETE,TRUNCATE,REFERENCES,TRIGGER') AS migrations,
                       has_table_privilege('tenants', 'INSERT,UPDATE,DELETE,TRUNCATE') AS change_tenants,
                       has_sequence_privilege('tenants_id_seq', 'SELECT,USAGE,UPDATE') AS tenant_sequence,
                       has_sequence_privilege('migrations_id_seq', 'SELECT,USAGE,UPDATE') AS migration_sequence,
                       has_table_privilege('users', 'UPDATE,DELETE,TRUNCATE') AS change_all_accounts,
                       has_column_privilege('users', 'email', 'UPDATE') AS change_email,
                       has_column_privilege('users', 'current_tenant_id', 'UPDATE') AS change_institution,
                       has_column_privilege('users', 'id', 'UPDATE') AS change_id,
                       has_column_privilege('users', 'password', 'UPDATE') AS reset_password,
                       has_table_privilege('tenants', 'SELECT') AS read_tenants
                SQL);
            $this->assertSame([
                'migrations' => false, 'change_tenants' => false, 'tenant_sequence' => false,
                'migration_sequence' => false, 'change_all_accounts' => false, 'change_email' => false,
                'change_institution' => false, 'change_id' => false, 'reset_password' => true, 'read_tenants' => true,
            ], (array) $acl);
        });
    }

    private function createProfilesInTwoTenants(): array
    {
        $migration = DB::connection('pgsql_migrator');
        $tenantA = $migration->table('tenants')->insertGetId([
            'public_id' => (string) Str::uuid(), 'name' => 'Tenant A', 'slug' => 'tenant-a',
            'status' => 'active', 'settings' => '{}', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $tenantB = $migration->table('tenants')->insertGetId([
            'public_id' => (string) Str::uuid(), 'name' => 'Tenant B', 'slug' => 'tenant-b',
            'status' => 'active', 'settings' => '{}', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $makeUser = function (string $email, int $tenantId) use ($migration): int {
            return $migration->table('users')->insertGetId([
                'name' => $email, 'email' => $email, 'current_tenant_id' => $tenantId,
                'password' => password_hash('TestingPassword!2026', PASSWORD_DEFAULT),
                'is_suspended' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
        };

        $userA = $makeUser('a@example.test', $tenantA);
        $privateUserA = $makeUser('private@example.test', $tenantA);
        $userB = $makeUser('b@example.test', $tenantB);

        foreach ([[$tenantA, $userA, 'tenant'], [$tenantA, $privateUserA, 'private'], [$tenantB, $userB, 'tenant']] as [$tenantId, $userId, $visibility]) {
            $migration->transaction(function () use ($migration, $tenantId, $userId, $visibility): void {
                $migration->select("select set_config('app.user_id', ?, true)", [(string) $userId]);
                $migration->select("select set_config('app.tenant_id', ?, true)", [(string) $tenantId]);
                $migration->table('tenant_memberships')->insert([
                    'tenant_id' => $tenantId, 'user_id' => $userId, 'role' => 'student', 'status' => 'active',
                    'joined_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                $migration->table('user_profiles')->insert([
                    'tenant_id' => $tenantId, 'user_id' => $userId, 'visibility' => $visibility,
                    'skills' => '[]', 'interests' => '[]', 'availability' => '{}',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            });
        }

        return [$tenantA, $userA, $privateUserA, $tenantB, $userB];
    }

    public function test_runtime_role_only_reads_profiles_allowed_by_tenant_and_visibility_policies(): void
    {
        [$tenantA, $userA, $privateUserA, , $userB] = $this->createProfilesInTwoTenants();
        $runtime = DB::connection('pgsql');
        $runtime->transaction(function () use ($runtime, $tenantA, $userA, $privateUserA, $userB): void {
            $runtime->select("select set_config('app.user_id', ?, true)", [(string) $userA]);
            $runtime->select("select set_config('app.tenant_id', ?, true)", [(string) $tenantA]);
            $visibleIds = $runtime->table('user_profiles')->orderBy('user_id')->pluck('user_id')->map(fn ($id) => (int) $id)->all();

            $this->assertContains($userA, $visibleIds, 'A user can read their own profile.');
            $this->assertNotContains($privateUserA, $visibleIds, 'A private profile is hidden from other users.');
            $this->assertNotContains($userB, $visibleIds, 'Profiles belonging to another tenant are hidden.');
        });
    }

    public function test_avatar_bytes_are_scoped_to_the_profile_tenant(): void
    {
        [$tenantA, $userA, , $tenantB, $userB] = $this->createProfilesInTwoTenants();
        $db = DB::connection('pgsql');
        $publicId = (string) \Illuminate\Support\Str::uuid();
        $db->transaction(function () use ($db, $tenantA, $userA, $publicId) {
            $db->select("SELECT set_config('app.tenant_id', ?, true), set_config('app.user_id', ?, true)", [(string) $tenantA, (string) $userA]);
            $profile = $db->table('user_profiles')->where('user_id', $userA)->value('id');
            $file = \Illuminate\Http\UploadedFile::fake()->image('portrait.jpg', 12, 12);
            $db->statement("INSERT INTO profile_avatars VALUES (?, ?, decode(?, 'base64'))", [
                $profile, $publicId, base64_encode(file_get_contents($file->getPathname())),
            ]);
            $this->assertTrue($db->table('profile_avatars')->where('public_id', $publicId)->exists());
        });
        $db->transaction(function () use ($db, $tenantB, $userB, $publicId) {
            $db->select("SELECT set_config('app.tenant_id', ?, true), set_config('app.user_id', ?, true)", [(string) $tenantB, (string) $userB]);
            $this->assertFalse($db->table('profile_avatars')->where('public_id', $publicId)->exists());
            $this->assertSame(0, $db->table('profile_avatars')->where('public_id', $publicId)->delete());
        });
    }

    public function test_fpm_checkout_isolates_tenants_on_one_physical_session_after_failed_transaction(): void
    {
        [$tenantA, $userA, , $tenantB, $userB] = $this->createProfilesInTwoTenants();
        $config = array_replace(config('database.connections.pgsql'), ['name' => 'pgsql', 'fpm_reuse' => true]);
        // CLI does not install the FPM connector. Exercise the real persistent driver explicitly in this process.
        $this->assertFalse(app()->bound('db.connector.pgsql'));
        $connector = new FpmPostgresConnector();
        $disabled = $connector->connect(array_replace($config, ['fpm_reuse' => false]));
        $migrator = $connector->connect(array_replace(config('database.connections.pgsql_migrator'), [
            'name' => 'pgsql_migrator', 'fpm_reuse' => true,
        ]));
        $this->assertFalse((bool) $disabled->getAttribute(\PDO::ATTR_PERSISTENT));
        $this->assertFalse((bool) $migrator->getAttribute(\PDO::ATTR_PERSISTENT));
        unset($disabled, $migrator);
        $first = $connector->connect($config);
        $backendId = $first->query('SELECT pg_backend_pid()')->fetchColumn();
        $first->prepare("SELECT set_config('app.tenant_id', ?, false), set_config('app.user_id', ?, false),
            set_config('app.portfolio_share', 'previous-session', false)")->execute([$tenantA, $userA]);
        $first->beginTransaction();
        $this->assertEquals([$userA], $first->query('SELECT user_id FROM user_profiles')->fetchAll(\PDO::FETCH_COLUMN));
        $first->exec("UPDATE user_profiles SET bio = 'unfinished'");
        try {
            $first->query("SELECT CAST('invalid' AS integer)");
            $this->fail('The simulated request should leave the transaction aborted.');
        } catch (\PDOException $exception) {
            $this->assertSame('22P02', $exception->getCode());
        }

        $second = $connector->connect($config);
        $this->assertSame($backendId, $second->query('SELECT pg_backend_pid()')->fetchColumn());
        $this->assertFalse($second->inTransaction());
        unset($first);
        $clear = $second->query("SELECT nullif(current_setting('app.tenant_id', true), '') IS NULL
            AND nullif(current_setting('app.user_id', true), '') IS NULL
            AND nullif(current_setting('app.portfolio_share', true), '') IS NULL")->fetchColumn();
        $this->assertTrue($clear);
        $this->assertEquals(0, $second->query('SELECT count(*) FROM user_profiles')->fetchColumn());
        $second->beginTransaction();
        $second->prepare("SELECT set_config('app.tenant_id', ?, true), set_config('app.user_id', ?, true)")
            ->execute([$tenantB, $userB]);
        $this->assertEquals([$userB], $second->query('SELECT user_id FROM user_profiles')->fetchAll(\PDO::FETCH_COLUMN));
        $second->commit();
        $this->assertEquals(0, $second->query('SELECT count(*) FROM user_profiles')->fetchColumn());
        $second->beginTransaction();
        $second->prepare("SELECT set_config('app.tenant_id', ?, true), set_config('app.user_id', ?, true)")
            ->execute([$tenantA, $userA]);
        $this->assertNull($second->query('SELECT bio FROM user_profiles')->fetchColumn());
        $second->commit();
    }

    public function test_runtime_user_cannot_insert_themselves_into_another_owners_project(): void
    {
        $migration = DB::connection('pgsql_migrator');
        $tenantId = $migration->table('tenants')->insertGetId([
            'public_id' => (string) Str::uuid(), 'name' => 'Tenant RLS', 'slug' => 'tenant-rls',
            'status' => 'active', 'settings' => '{}', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $userA = $migration->table('users')->insertGetId([
            'name' => 'User A', 'email' => 'owner-a@example.test', 'current_tenant_id' => $tenantId,
            'password' => password_hash('TestingPassword!2026', PASSWORD_DEFAULT), 'is_suspended' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $userB = $migration->table('users')->insertGetId([
            'name' => 'User B', 'email' => 'owner-b@example.test', 'current_tenant_id' => $tenantId,
            'password' => password_hash('TestingPassword!2026', PASSWORD_DEFAULT), 'is_suspended' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach ([$userA, $userB] as $userId) {
            $migration->transaction(function () use ($migration, $tenantId, $userId): void {
                $migration->select("select set_config('app.user_id', ?, true)", [(string) $userId]);
                $migration->select("select set_config('app.tenant_id', ?, true)", [(string) $tenantId]);
                $migration->table('tenant_memberships')->insert([
                    'tenant_id' => $tenantId, 'user_id' => $userId, 'role' => 'student', 'status' => 'active',
                    'joined_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            });
        }

        $projectId = $migration->transaction(function () use ($migration, $tenantId, $userA, $userB): int {
            $migration->select("select set_config('app.user_id', ?, true)", [(string) $userB]);
            $migration->select("select set_config('app.tenant_id', ?, true)", [(string) $tenantId]);
            $projectId = $migration->table('projects')->insertGetId([
                'public_id' => (string) Str::uuid(), 'tenant_id' => $tenantId, 'owner_id' => $userB,
                'title' => 'Project owned by B', 'summary' => 'This project belongs to user B only.',
                'description' => 'A long enough project description used by the PostgreSQL RLS feature test.',
                'category' => 'technology', 'skills' => '["Laravel"]', 'project_type' => 'collaboration',
                'status' => 'open', 'compensation_type' => 'unpaid', 'location_mode' => 'remote',
                'member_limit' => 5, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $migration->table('project_members')->insert([
                'tenant_id' => $tenantId, 'project_id' => $projectId, 'user_id' => $userB,
                'role' => 'owner', 'member_status' => 'active', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $migration->table('project_members')->insert([
                'tenant_id' => $tenantId, 'project_id' => $projectId, 'user_id' => $userA,
                'role' => 'contributor', 'member_status' => 'invited', 'created_at' => now(), 'updated_at' => now(),
            ]);
            return $projectId;
        });

        $runtime = DB::connection('pgsql');
        $runtime->transaction(function () use ($runtime, $tenantId, $userA, $projectId): void {
            $runtime->select("select set_config('app.user_id', ?, true)", [(string) $userA]);
            $runtime->select("select set_config('app.tenant_id', ?, true)", [(string) $tenantId]);
            try {
                $runtime->transaction(function () use ($runtime, $tenantId, $userA, $projectId): void {
                    $runtime->table('project_members')->insert([
                        'tenant_id' => $tenantId, 'project_id' => $projectId, 'user_id' => $userA,
                        'role' => 'contributor', 'member_status' => 'active', 'created_at' => now(), 'updated_at' => now(),
                    ]);
                });
                $this->fail('RLS must reject self-insertion into a project owned by another user.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString('row-level security', strtolower($exception->getMessage()));
            }

            $this->assertSame(0, $runtime->table('projects')->where('id', $projectId)->update(['title' => 'Tampered by A']),
                'A tenant member who is not the owner must not update another owner project.');
            $this->assertSame(0, $runtime->table('tenant_memberships')->where('user_id', $userA)->update(['role' => 'admin']),
                'A user must not promote their own tenant membership through the runtime role.');

            try {
                $runtime->transaction(function () use ($runtime, $projectId, $userA): void {
                    $runtime->table('project_members')->where('project_id', $projectId)->where('user_id', $userA)
                        ->update(['member_status' => 'active', 'role' => 'owner']);
                });
                $this->fail('An invitee must not change their role while accepting an invitation.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString('Project membership update is not permitted', $exception->getMessage());
            }

            $this->assertSame(1, $runtime->table('project_members')->where('project_id', $projectId)->where('user_id', $userA)
                ->where('member_status', 'invited')->update(['member_status' => 'active']),
                'An invitee should be able to accept their own invitation without changing identity or role.');
        });
    }

}
