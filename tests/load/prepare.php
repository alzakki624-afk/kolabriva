<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$server = is_file(getcwd().'/artisan') ? getcwd() : dirname(__DIR__, 2).'/server';
require $server.'/vendor/autoload.php';
$app = require $server.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (!$app->environment(['local', 'testing', 'staging'])) {
    throw new RuntimeException('Gunakan database pengembangan atau staging.');
}
$count = filter_var($argv[1] ?? 100, FILTER_VALIDATE_INT, ['options' => ['min_range' => 3, 'max_range' => 100]]);
if (!$count) {
    throw new InvalidArgumentException('Pilih 3 sampai 100 peserta uji.');
}
$slug = 'studio-uji-'.Str::lower(Str::random(10));
$file = tempnam(sys_get_temp_dir(), 'kolabriva-qa-');
if (!$file) {
    throw new RuntimeException('Direktori sementara tidak dapat ditulis.');
}
$names = ['Nara Putri', 'Dimas Aditya', 'Intan Safira', 'Arif Maulana', 'Fitri Ramadhani'];
$withAdmin = in_array('--admin', $argv, true);
$titles = ['Pameran Karya Kampus', 'Identitas Visual Festival Seni', 'Katalog Digital Kedai Kopi', 'Peta Akses Kampus'];
$db = DB::connection('pgsql_migrator');
$accounts = [];

try {
    $db->transaction(function () use ($db, $count, $slug, $names, $titles, $file, $withAdmin, &$accounts) {
        $timestamp = ['created_at' => now(), 'updated_at' => now()];
        $tenant = $db->table('tenants')->insertGetId([
            'public_id' => (string) Str::uuid(), 'slug' => $slug, 'name' => 'Studio Uji Kolabriva', 'status' => 'active',
        ] + $timestamp);
        for ($index = 0; $index < $count; $index++) {
            $user = [
                'email' => "peserta".($index + 1)."@$slug.example.test",
                'password' => Str::password(24),
            ];
            $id = $db->table('users')->insertGetId([
                'email' => $user['email'], 'password' => Hash::make($user['password']),
                'name' => $names[$index] ?? 'Peserta '.($index + 1),
                'email_verified_at' => now(), 'current_tenant_id' => $tenant,
            ] + $timestamp);
            $db->select("SELECT set_config('app.user_id', ?, true), set_config('app.tenant_id', ?, true)", [(string) $id, (string) $tenant]);
            $db->table('tenant_memberships')->insert([
                'tenant_id' => $tenant, 'user_id' => $id, 'role' => $withAdmin && $index === 2 ? 'site_admin' : 'student',
                'status' => 'active', 'joined_at' => now(),
            ] + $timestamp);
            $db->table('user_profiles')->insert([
                'tenant_id' => $tenant, 'user_id' => $id, 'faculty' => 'Sains dan Teknologi',
                'study_program' => 'Sistem Informasi', 'skills' => '["Desain","Riset"]', 'visibility' => 'tenant',
            ] + $timestamp);
            if (isset($titles[$index])) {
                $project = $db->table('projects')->insertGetId([
                    'public_id' => (string) Str::uuid(), 'tenant_id' => $tenant, 'owner_id' => $id,
                    'title' => $titles[$index], 'summary' => 'Merancang pengalaman baru bersama teman lintas program studi.',
                    'description' => 'Tim kampus menyiapkan konsep, dokumentasi, dan publikasi karya untuk ditinjau bersama.',
                    'category' => ['event', 'design', 'business', 'technology'][$index], 'skills' => '["Desain","Riset"]',
                    'member_limit' => 5, 'deadline' => now()->addDays(14 + $index),
                ] + $timestamp);
                $db->table('project_members')->insert([
                    'tenant_id' => $tenant, 'project_id' => $project, 'user_id' => $id, 'role' => 'owner', 'member_status' => 'active',
                ] + $timestamp);
                foreach (['Diskusi konsep' => 'done', 'Susun jadwal tim' => 'in_progress', 'Tinjau hasil bersama' => 'todo'] as $task => $status) {
                    $db->table('project_tasks')->insert([
                        'tenant_id' => $tenant, 'project_id' => $project, 'created_by' => $id, 'assigned_to' => $id,
                        'title' => $task, 'status' => $status, 'due_at' => today()->addHours(16),
                    ] + $timestamp);
                }
            }
            $accounts[] = $user;
        }
        if (file_put_contents($file, json_encode($accounts, JSON_THROW_ON_ERROR)) === false) {
            throw new RuntimeException('Gagal menyimpan kredensial uji.');
        }
    });
} catch (Throwable $error) {
    unlink($file);
    throw $error;
}
echo "$file".PHP_EOL;
