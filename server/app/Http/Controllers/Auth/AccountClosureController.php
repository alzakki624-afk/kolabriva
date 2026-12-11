<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountClosureCode;
use App\Services\AuditTrail;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class AccountClosureController extends Controller
{
    private const CHALLENGE = 'account_closure_challenge';

    public function challenge(Request $request): RedirectResponse
    {
        $code = str_pad((string) random_int(0, 99_999_999), 8, '0', STR_PAD_LEFT);
        try {
            $request->user()->notify(new AccountClosureCode($code));
        } catch (Throwable $error) {
            Log::warning('account_closure.mail_unavailable', ['error_type' => $error::class]);
            return back()->withErrors(['challenge' => 'Kode belum dapat dikirim. Coba lagi atau hubungi pengelola uji coba.']);
        }
        $request->session()->put(self::CHALLENGE, [
            'digest' => $this->digest($request, $code),
            'expires' => now()->addMinutes(10)->timestamp,
        ]);
        return redirect()->route('account.closure')->with('closure_notice', 'Kode dikirim ke alamat surel terverifikasi milikmu.');
    }

    public function confirm(Request $request, TenantContext $context): RedirectResponse
    {
        $challenge = $request->session()->get(self::CHALLENGE);
        $code = $request->input('code');
        if (!is_string($code) || preg_match('/\A[0-9]{8}\z/', $code) !== 1 || !$challenge
            || $challenge['expires'] <= now()->timestamp || !hash_equals($challenge['digest'], $this->digest($request, $code))) {
            return back()->withErrors(['code' => 'Kode tidak sesuai atau sudah kedaluwarsa. Periksa surel atau minta kode baru.']);
        }
        if (!$request->boolean('confirm_closure')) {
            return back()->withErrors(['confirm_closure' => 'Konfirmasi dampak penutupan akun sebelum melanjutkan.']);
        }
        $db = DB::connection('pgsql');
        $reference = (string) Str::uuid();
        $db->transaction(function () use ($request, $db, $reference, $context) {
            $user = User::on('pgsql')->whereKey($request->user()->getKey())->lockForUpdate()->firstOrFail();
            abort_if($user->is_suspended || !$user->hasVerifiedEmail()
                || $user->email !== $request->user()->email, 403);
            $context->setIdentity($user);
            $db->table('account_closure_requests')->insert([
                'public_id' => $reference, 'user_id' => $user->id, 'tenant_id' => $user->current_tenant_id,
            ]);
            $user->forceFill(['is_suspended' => true, 'remember_token' => Str::random(60)])->save();
            $db->table('password_reset_tokens')->where('email', $user->email)->delete();
            if (config('session.driver') === 'database') {
                $db->table(config('session.table'))->where('user_id', $user->id)->delete();
            }
            AuditTrail::record($user, 'account.closure_requested', $reference);
        });
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('account.closure.received')->with('closure_receipt', $reference);
    }

    private function digest(Request $request, string $code): string
    {
        $user = $request->user();
        return hash_hmac('sha256', implode('|', [$user->getKey(), $user->email, $request->session()->getId(), $code]), config('app.key'));
    }
}
