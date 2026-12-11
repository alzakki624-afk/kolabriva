<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountClosureReview extends Command
{
    protected $signature = 'kolabriva:account-closure {reference? : Nomor permintaan} {--action= : retain atau anonymize} {--operator= : Identitas operator} {--note= : Referensi keputusan dan cakupan retensi}';
    protected $description = 'Tinjau antrean penutupan akun dan catat keputusan operator pilot.';

    public function handle(): int
    {
        $db = DB::connection('pgsql_migrator');
        $reference = $this->argument('reference');
        $action = $this->option('action');
        if (!$reference && !$action) {
            $rows = $db->table('account_closure_requests')->whereIn('status', ['pending', 'retained'])
                ->orderBy('requested_at')->limit(100)->get(['public_id', 'tenant_id', 'status', 'requested_at']);
            $this->table(['Referensi', 'Institusi', 'Status', 'Diajukan'], $rows->map(fn ($row) => (array) $row)->all());
            return self::SUCCESS;
        }
        if (!is_string($reference) || !Str::isUuid($reference)) {
            $this->error('Berikan UUID permintaan yang valid.');
            return self::FAILURE;
        }
        if (!$action) {
            $case = $db->table('account_closure_requests')->where('public_id', $reference)->first();
            if (!$case) { $this->error('Permintaan tidak ditemukan.'); return self::FAILURE; }
            $this->info($case->status);
            $this->line($case->dispositions);
            return self::SUCCESS;
        }
        $operator = trim((string) $this->option('operator'));
        $note = trim((string) $this->option('note'));
        if (!in_array($action, ['retain', 'anonymize'], true) || $operator === '' || strlen($operator) > 100 || $note === '' || strlen($note) > 500) {
            $this->error('Pilih retain/anonymize serta berikan identitas operator dan referensi keputusan. Hindari data pribadi dalam catatan.');
            return self::FAILURE;
        }

        $changed = $db->transaction(function () use ($db, $reference, $action, $operator, $note) {
            $case = $db->table('account_closure_requests')->where('public_id', $reference)->lockForUpdate()->first();
            if (!$case || $case->status === 'anonymized') return false;
            $user = $db->table('users')->where('id', $case->user_id)->lockForUpdate()->first();
            if (!$user || !$user->is_suspended) return false;
            $db->select("SELECT set_config('app.user_id', ?, true), set_config('app.tenant_id', ?, true), set_config('app.closure_ref', ?, true)", [
                (string) $case->user_id, (string) $case->tenant_id, $reference,
            ]);
            if ($action === 'anonymize') $this->anonymize($db, $case, $user);
            $history = json_decode($case->dispositions, true, 512, JSON_THROW_ON_ERROR);
            $history[] = [
                'action' => $action, 'operator' => $operator, 'db_role' => $db->selectOne('SELECT session_user AS role')->role,
                'note' => $note, 'recorded_at' => now()->toIso8601String(),
            ];
            $db->table('account_closure_requests')->where('public_id', $reference)->update([
                'status' => $action === 'retain' ? 'retained' : 'anonymized',
                'dispositions' => json_encode($history, JSON_THROW_ON_ERROR),
            ]);
            return true;
        });
        if (!$changed) {
            $this->error('Keputusan tidak diterapkan. Periksa referensi, status kasus, dan status akun.');
            return self::FAILURE;
        }
        $this->info('Keputusan operator tersimpan.');
        return self::SUCCESS;
    }

    private function anonymize(Connection $db, object $case, object $user): void
    {
        foreach (['removed_memberships', 'ai_conversations', 'user_notifications', 'appearance_preferences', 'feature_records', 'user_profiles'] as $table) {
            $db->table($table)->where('user_id', $user->id)->where('tenant_id', $case->tenant_id)->delete();
        }
        $db->table('password_reset_tokens')->where('email', $user->email)->delete();
        $db->table('users')->where('id', $user->id)->update([
            'name' => 'Mantan anggota', 'email' => 'closed+'.$case->public_id.'@account.invalid',
            'password' => null, 'google_id' => null, 'remember_token' => null, 'email_verified_at' => null,
            'updated_at' => now(),
        ]);
    }
}
