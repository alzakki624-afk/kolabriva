<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::connection('pgsql_migrator')->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->string('google_id')->nullable()->unique();
            $table->unsignedBigInteger('current_tenant_id')->nullable()->index();
            $table->boolean('is_suspended')->default(false);
            $table->rememberToken();
            $table->timestampsTz();
        });

        Schema::connection('pgsql_migrator')->create('tenants', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('name', 160);
            $table->string('slug', 120)->unique();
            $table->string('logo_url')->nullable();
            $table->string('status', 24)->default('active');
            $table->jsonb('settings')->default('{}');
            $table->timestampsTz();
        });

        Schema::connection('pgsql_migrator')->create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('avatar_url')->nullable();
            $table->string('faculty', 140)->nullable();
            $table->string('study_program', 140)->nullable();
            $table->unsignedSmallInteger('semester')->nullable();
            $table->text('bio')->nullable();
            $table->jsonb('skills')->default('[]');
            $table->jsonb('interests')->default('[]');
            $table->jsonb('availability')->default('{}');
            $table->string('visibility', 24)->default('tenant');
            $table->timestampsTz();
            $table->unique(['tenant_id', 'user_id']);
            $table->index(['tenant_id', 'faculty', 'study_program']);
        });

        Schema::connection('pgsql_migrator')->create('tenant_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 24)->default('student');
            $table->string('status', 24)->default('pending');
            $table->timestampTz('joined_at')->nullable();
            $table->timestampsTz();
            $table->unique(['tenant_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::connection('pgsql_migrator')->create('projects', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 180);
            $table->text('summary');
            $table->longText('description');
            $table->string('category', 40);
            $table->jsonb('skills')->default('[]');
            $table->string('project_type', 24)->default('collaboration');
            $table->string('status', 24)->default('open');
            $table->string('compensation_type', 24)->default('unpaid');
            $table->decimal('budget_min', 14, 2)->nullable();
            $table->decimal('budget_max', 14, 2)->nullable();
            $table->string('location_mode', 20)->default('remote');
            $table->string('location_label', 160)->nullable();
            $table->unsignedSmallInteger('member_limit')->default(3);
            $table->timestampTz('deadline')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestampsTz();
            $table->index(['tenant_id', 'status', 'created_at']);
            $table->index(['tenant_id', 'category', 'status']);
            $table->index(['owner_id', 'created_at']);
        });

        Schema::connection('pgsql_migrator')->create('project_applications', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('message')->nullable();
            $table->string('status', 24)->default('pending');
            $table->timestampsTz();
            $table->unique(['project_id', 'user_id']);
            $table->index(['tenant_id', 'user_id', 'status']);
        });

        Schema::connection('pgsql_migrator')->create('project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 40)->default('contributor');
            $table->string('member_status', 24)->default('active');
            $table->timestampsTz();
            $table->unique(['project_id', 'user_id']);
            $table->index(['tenant_id', 'user_id']);
        });

        Schema::connection('pgsql_migrator')->create('project_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->text('details')->nullable();
            $table->string('status', 24)->default('todo');
            $table->timestampTz('due_at')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestampsTz();
            $table->index(['tenant_id', 'project_id', 'status']);
        });

        Schema::connection('pgsql_migrator')->create('project_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestampsTz();
            $table->index(['project_id', 'created_at']);
        });

        Schema::connection('pgsql_migrator')->create('user_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('addressee_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 24)->default('pending');
            $table->timestampsTz();
            $table->unique(['requester_id', 'addressee_id']);
            $table->index(['tenant_id', 'addressee_id', 'status']);
        });

        DB::connection('pgsql_migrator')->statement('CREATE UNIQUE INDEX user_connections_pair_unique ON user_connections (LEAST(requester_id, addressee_id), GREATEST(requester_id, addressee_id))');

        Schema::connection('pgsql_migrator')->create('portfolio_records', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->text('description');
            $table->jsonb('skills')->default('[]');
            $table->string('evidence_url')->nullable();
            $table->string('verification_status', 24)->default('unverified');
            $table->string('visibility', 24)->default('tenant');
            $table->timestampTz('verified_at')->nullable();
            $table->timestampsTz();
            $table->index(['tenant_id', 'user_id', 'visibility']);
        });

        DB::connection('pgsql_migrator')->statement("CREATE UNIQUE INDEX portfolio_project_user_unique ON portfolio_records (project_id, user_id) WHERE project_id IS NOT NULL");

        Schema::connection('pgsql_migrator')->create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 60);
            $table->string('title', 180);
            $table->text('body');
            $table->jsonb('data')->default('{}');
            $table->timestampTz('read_at')->nullable();
            $table->timestampsTz();
            $table->index(['tenant_id', 'user_id', 'read_at', 'created_at']);
        });

        Schema::connection('pgsql_migrator')->create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180)->default('Percakapan baru');
            $table->timestampTz('last_message_at')->nullable();
            $table->timestampsTz();
            $table->index(['tenant_id', 'user_id', 'last_message_at']);
        });
        Schema::connection('pgsql_migrator')->create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->text('content');
            $table->jsonb('metadata')->default('{}');
            $table->timestampsTz();
            $table->index(['tenant_id', 'conversation_id', 'created_at']);
        });

        Schema::connection('pgsql_migrator')->create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::connection('pgsql_migrator')->create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::connection('pgsql_migrator')->create('cache', function (Blueprint $table) {
            $table->string('key')->primary(); $table->mediumText('value'); $table->integer('expiration');
        });
        Schema::connection('pgsql_migrator')->create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary(); $table->string('owner'); $table->integer('expiration');
        });
        Schema::connection('pgsql_migrator')->create('jobs', function (Blueprint $table) {
            $table->bigIncrements('id'); $table->string('queue')->index(); $table->longText('payload');
            $table->unsignedTinyInteger('attempts'); $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at'); $table->unsignedInteger('created_at');
        });
        Schema::connection('pgsql_migrator')->create('failed_jobs', function (Blueprint $table) {
            $table->id(); $table->string('uuid')->unique(); $table->text('connection');
            $table->text('queue'); $table->longText('payload'); $table->longText('exception');
            $table->timestampTz('failed_at')->useCurrent();
        });

        Schema::connection('pgsql_migrator')->table('users', function (Blueprint $table) {
            $table->foreign('current_tenant_id', 'users_current_tenant_fk')->references('id')->on('tenants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['failed_jobs','jobs','cache_locks','cache','password_reset_tokens','sessions','ai_messages','ai_conversations','user_notifications','user_profiles','portfolio_records','user_connections','project_comments','project_tasks','project_members','project_applications','projects','tenant_memberships','users','tenants'] as $table) {
            Schema::connection('pgsql_migrator')->dropIfExists($table);
        }
    }
};
