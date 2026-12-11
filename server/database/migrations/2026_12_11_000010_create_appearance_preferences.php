<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('pgsql_migrator')->create('appearance_preferences', function (Blueprint $table) {
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->jsonb('preferences');
            $table->primary(['tenant_id', 'user_id']);
        });
        DB::connection('pgsql_migrator')->unprepared(<<<'SQL'
            ALTER TABLE appearance_preferences ENABLE ROW LEVEL SECURITY;
            ALTER TABLE appearance_preferences FORCE ROW LEVEL SECURITY;
            CREATE POLICY personal_preferences ON appearance_preferences
            USING (
                user_id = nullif(current_setting('app.user_id', true), '')::bigint
                AND tenant_id = nullif(current_setting('app.tenant_id', true), '')::bigint
            );
        SQL);
    }

    public function down(): void
    {
        Schema::connection('pgsql_migrator')->dropIfExists('appearance_preferences');
    }
};
