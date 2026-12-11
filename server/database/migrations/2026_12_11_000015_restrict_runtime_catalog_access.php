<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const ACCOUNT_FIELDS = 'name, password, email_verified_at, google_id, is_suspended, remember_token, updated_at';

    private function runtimeRole(): string
    {
        $name = config('database.connections.pgsql.username');

        return '"'.str_replace('"', '""', $name).'"';
    }

    public function up(): void
    {
        $runtime = $this->runtimeRole();
        $fields = self::ACCOUNT_FIELDS;

        DB::connection('pgsql_migrator')->unprepared(<<<SQL
            REVOKE ALL PRIVILEGES ON TABLE migrations FROM {$runtime};
            REVOKE ALL PRIVILEGES ON SEQUENCE migrations_id_seq, tenants_id_seq FROM {$runtime};
            REVOKE INSERT, UPDATE, DELETE ON TABLE tenants FROM {$runtime};
            REVOKE UPDATE, DELETE ON TABLE users FROM {$runtime};
            GRANT UPDATE ({$fields}) ON TABLE users TO {$runtime};
            SQL);
    }

    public function down(): void
    {
        $runtime = $this->runtimeRole();
        $fields = self::ACCOUNT_FIELDS;

        DB::connection('pgsql_migrator')->unprepared(<<<SQL
            REVOKE UPDATE ({$fields}) ON TABLE users FROM {$runtime};
            GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE migrations TO {$runtime};
            GRANT USAGE, SELECT ON SEQUENCE migrations_id_seq, tenants_id_seq TO {$runtime};
            GRANT INSERT, UPDATE, DELETE ON TABLE tenants TO {$runtime};
            GRANT UPDATE, DELETE ON TABLE users TO {$runtime};
            SQL);
    }
};
