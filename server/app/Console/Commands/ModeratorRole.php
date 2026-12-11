<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ModeratorRole extends Command
{
    protected $signature = 'kolabriva:moderator {tenant : Slug institusi} {email : Email akun terverifikasi} {--revoke}';
    protected $description = 'Tetapkan atau cabut akses moderasi melalui koneksi migrator milik operator.';

    public function handle(): int
    {
        $db = DB::connection('pgsql_migrator');
        $user = $db->table('users as u')->join('tenants as t', 't.id', '=', 'u.current_tenant_id')
            ->where('t.slug', $this->argument('tenant'))->where('u.email', mb_strtolower($this->argument('email')))
            ->where('u.is_suspended', false)->whereNotNull('u.email_verified_at')->first(['u.id', 't.id as tenant']);
        if (!$user) {
            $this->error('Akun terverifikasi tidak ditemukan pada institusi ini.');
            return self::FAILURE;
        }
        $revoke = $this->option('revoke');
        $changed = $db->transaction(function () use ($user, $db, $revoke) {
            $db->select("SELECT set_config('app.tenant_id', ?, true), set_config('app.user_id', ?, true)", [(string) $user->tenant, (string) $user->id]);
            $changed = $db->table('tenant_memberships')->where('tenant_id', $user->tenant)->where('user_id', $user->id)
                ->where('status', 'active')->where('role', $revoke ? 'moderator' : 'student')
                ->update(['role' => $revoke ? 'student' : 'moderator', 'updated_at' => now()]);
            if ($changed) {
                $db->table('audit_logs')->insert([
                    'tenant_id' => $user->tenant, 'event' => 'operator.moderator_role_changed',
                    'subject' => $user->id.($revoke ? ':revoked' : ':granted'),
                ]);
            }
            return $changed;
        });
        $this->info($changed ? 'Perubahan akses moderasi tercatat.' : 'Tidak ada perubahan peran.');
        return self::SUCCESS;
    }
}
