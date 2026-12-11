<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class LocalAdministrator extends Command
{
    protected $signature = 'kolabriva:local-admin {email} {--stdin : Baca satu baris kata sandi melalui input standar}';
    protected $description = 'Buat administrator pratinjau lokal melalui peran migrator.';

    public function handle(): int
    {
        if (!app()->environment('local')) {
            $this->error('Perintah ini hanya tersedia di lingkungan lokal.');
            return self::FAILURE;
        }
        $email = Str::lower(trim($this->argument('email')));
        $password = $this->option('stdin') ? rtrim((string) fgets(STDIN), "\r\n") : (string) $this->secret('Kata sandi akun lokal');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 12 || strlen($password) > 72) {
            $this->error('Periksa alamat email dan panjang kata sandi (minimal 12 karakter, maksimal 72 bita).');
            return self::FAILURE;
        }
        $db = DB::connection('pgsql_migrator');
        $db->transaction(function () use ($db, $email, $password) {
            $tenant = $db->table('tenants')->where('slug',config('app.tenant_slug'))->where('status','active')->firstOrFail();
            $user = $db->table('users')->where('email',$email)->lockForUpdate()->first();
            $stamp = ['created_at'=>now(),'updated_at'=>now()];
            $id = $user?->id ?? $db->table('users')->insertGetId([
                'name'=>'Admin Kolabriva','email'=>$email,'password'=>Hash::make($password),
                'email_verified_at'=>now(),'current_tenant_id'=>$tenant->id,
            ] + $stamp);
            $db->select("SELECT set_config('app.tenant_id', ?, true), set_config('app.user_id', ?, true)", [(string) $tenant->id,(string) $id]);
            if ($user) {
                $existing = $db->table('tenant_memberships')->where('tenant_id',$tenant->id)->where('user_id',$id)
                    ->where('role','site_admin')->where('status','active')->exists();
                if (!$existing || $user->is_suspended || !$user->email_verified_at || !Hash::check($password, (string) $user->password)) {
                    throw new \RuntimeException('Alamat email telah dipakai oleh akun lain atau kata sandinya berbeda.');
                }
                return;
            }
            $db->table('tenant_memberships')->insert([
                'tenant_id'=>$tenant->id,'user_id'=>$id,'role'=>'site_admin','status'=>'active','joined_at'=>now(),
            ] + $stamp);
            $db->table('audit_logs')->insert(['tenant_id'=>$tenant->id,'event'=>'operator.site_admin.provisioned','subject'=>(string)$id]);
        });
        $this->info('Administrator pratinjau siap.');
        return self::SUCCESS;
    }
}
