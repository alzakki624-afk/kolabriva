<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\AccountMailUnavailable;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\UserProfile;
use App\Notifications\ConfirmGoogleMailbox;
use App\Services\TenantContext;
use App\Services\AuditTrail;
use Closure;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SessionController extends Controller
{
    public function __construct(private TenantContext $context) {}

    public function register(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => $this->passwordRules(),
            'invite_code' => ['required', 'string', 'max:100'],
            'terms_accepted' => ['accepted'],
        ]);

        if (!$this->validInvitation($validated['invite_code'])) {
            throw ValidationException::withMessages(['invite_code' => 'Kode undangan tidak valid.']);
        }

        try {
            $user = $this->enroll([
                'name' => $validated['name'], 'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Alamat email sudah terdaftar.']);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        try {
            event(new Registered($user));
            $message = 'Akun dibuat. Periksa email untuk memverifikasi akunmu.';
        } catch (AccountMailUnavailable) {
            $request->session()->put('verification_delivery_unavailable', true);
            $message = AccountMailUnavailable::MESSAGE;
        }

        return response()->json([
            'message' => $message,
            'user' => $user->only('id', 'name', 'email', 'email_verified_at'),
        ], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'max:200'],
        ]);
        $email = Str::lower($credentials['email']);
        $password = $credentials['password'];
        $destination = '/app';
        $authorizeCampus = function (User $candidate) use (&$destination): bool {
            $destination = $this->context->run($candidate, function () use ($candidate) {
                AuditTrail::record($candidate, 'auth.login', $candidate->id);
                return $candidate->canAdminister() ? '/admin' : '/app';
            });
            return true;
        };
        if ((config('hashing.driver') === 'bcrypt' && strlen($password) > 72)
            || !Auth::guard('web')->attemptWhen(['email' => $email, 'password' => $password, 'is_suspended' => false],
                $authorizeCampus, $request->boolean('remember'))) {
            Log::notice('auth.login_failed', ['account_ref' => hash_hmac('sha256', $email, (string) config('app.key'))]);
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        $request->session()->regenerate();
        $user = Auth::guard('web')->user();
        return response()->json(['user' => $user->only('id', 'name', 'email', 'email_verified_at'), 'destination' => $destination]);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);
        try {
            PasswordBroker::sendResetLink(['email' => Str::lower($request->input('email'))]);
        } catch (AccountMailUnavailable) {
            // Delivery has been logged. The public response is identical for every valid address.
        }
        return response()->json(['message' => 'Jika email terdaftar, instruksi reset akan dikirim.']);
    }

    public function resendVerification(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email sudah terverifikasi. Silakan buka ruang kampus.']);
        }
        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (AccountMailUnavailable) {
            $request->session()->put('verification_delivery_unavailable', true);
            return response()->json(['message' => AccountMailUnavailable::MESSAGE], 503);
        }
        $request->session()->forget('verification_delivery_unavailable');

        return response()->json(['message' => 'Permintaan pengiriman diterima. Periksa kotak masuk dan folder pesan sampah.']);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => $this->passwordRules(),
        ]);
        $data['email'] = Str::lower($data['email']);
        $status = PasswordBroker::reset($data, function (User $user, string $password) {
            DB::transaction(function () use ($user, $password) {
                $user->forceFill(['password' => Hash::make($password)])->setRememberToken(Str::random(60));
                $user->save();
                if ($user->current_tenant_id) {
                    $this->context->setIdentity($user);
                    AuditTrail::record($user, 'auth.password_reset', $user->id);
                }
            });
            event(new PasswordReset($user));
        });
        if ($status !== PasswordBroker::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa.']);
        }
        return response()->json(['message' => 'Kata sandi berhasil diperbarui.']);
    }

    public function googleStart(Request $request)
    {
        $data = $request->validate(['invite_code' => ['nullable', 'string', 'max:100'], 'terms_accepted' => ['sometimes','accepted']]);
        abort_unless(config('services.google.client_id') && config('services.google.client_secret') && config('services.google.redirect'),
            503, 'Masuk dengan Google belum tersedia. Gunakan email dan kata sandi.');
        $request->session()->put('google_invitation_verified', $this->validInvitation($data['invite_code'] ?? ''));
        $request->session()->forget('google_mailbox_proof');
        $request->session()->put('google_terms_accepted', $request->boolean('terms_accepted'));
        $authorization = Socialite::driver('google')->redirect();
        return response()->json(['url' => $authorization->getTargetUrl()]);
    }

    public function googleCallback(Request $request)
    {
        $invited = $request->session()->pull('google_invitation_verified') === true;
        $consented = $request->session()->pull('google_terms_accepted') === true;
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect('/login?error=google');
        }

        $verified = filter_var($google->user['email_verified'] ?? $google->user['verified_email'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $subject = $google->getId();
        $address = $google->getEmail();
        if (!$verified || !is_string($subject) || $subject === '' || strlen($subject) > 255
            || !is_string($address) || strlen($address) > 255 || !filter_var($address, FILTER_VALIDATE_EMAIL)) {
            return redirect('/login?error=google_unverified');
        }

        $email = Str::lower($address);
        $hostedDomain = $google->user['hd'] ?? null;
        $identity = [
            'email' => $email, 'subject' => $subject,
            'name' => Str::limit($google->getName() ?: 'Mahasiswa', 120, ''),
            'authoritative' => str_ends_with($email, '@gmail.com') || (is_string($hostedDomain) && trim($hostedDomain) !== ''),
        ];

        return $this->finishGoogleLogin($request, $identity, $invited, $consented);
    }

    public function confirmGoogleMailbox(Request $request, string $challenge): RedirectResponse
    {
        $proof = $request->session()->get('google_mailbox_proof');
        if (!$proof || !hash_equals($proof['digest'], hash('sha256', $challenge))) {
            return redirect('/login?error=google_proof');
        }
        $request->session()->forget('google_mailbox_proof');

        return $this->finishGoogleLogin($request, $proof['identity'], true, true, true);
    }

    private function finishGoogleLogin(Request $request, array $identity, bool $invited, bool $consented, bool $confirmed = false): RedirectResponse
    {
        try {
            $result = DB::connection('pgsql')->transaction(function () use ($identity, $invited, $consented, $confirmed) {
                $subject = $identity['subject'];
                $user = User::where('google_id', $subject)->lockForUpdate()->first()
                    ?? User::where('email', $identity['email'])->lockForUpdate()->first();
                if (!$user) {
                    if (!$invited) return redirect('/register?error=invite_required');
                    if (!$consented) return redirect('/register?error=consent_required');
                    if (!$identity['authoritative'] && !$confirmed) return null;
                    $user = $this->enroll([
                        'name' => $identity['name'], 'email' => $identity['email'],
                        'google_id' => $subject, 'email_verified_at' => now(),
                    ]);
                }
                if ($user->is_suspended || !$user->hasVerifiedEmail()) return redirect('/login?error=google');
                if ($user->google_id !== $subject && ($user->google_id !== null || !$identity['authoritative'])) {
                    return redirect('/login?error=google_local');
                }

                $this->context->run($user, function () use ($user, $subject) {
                    if ($user->google_id === null) {
                        $user->forceFill(['google_id' => $subject])->save();
                        AuditTrail::record($user, 'auth.google_linked', $user->id);
                    }
                    AuditTrail::record($user, 'auth.google_login', $user->id);
                });
                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            return redirect('/login?error=google');
        }
        if ($result instanceof RedirectResponse) return $result;
        if (!$result) return $this->sendGoogleMailboxProof($request, $identity);

        $destination = $this->context->run($result, fn () => $result->canAdminister() ? '/admin' : '/app');
        Auth::guard('web')->login($result, true);
        $request->session()->regenerate();
        return redirect($destination);
    }

    private function sendGoogleMailboxProof(Request $request, array $identity): RedirectResponse
    {
        $challenge = Str::random(48);
        $url = URL::temporarySignedRoute('google.mailbox', now()->addMinutes(10), ['challenge' => $challenge]);
        $request->session()->put('google_mailbox_proof', ['digest' => hash('sha256', $challenge), 'identity' => $identity]);
        try {
            Notification::route('mail', $identity['email'])->notify(new ConfirmGoogleMailbox($url));
        } catch (\Exception $error) {
            Log::warning('auth.google_mail_unavailable', ['exception' => $error::class]);
            $request->session()->forget('google_mailbox_proof');
            return redirect('/register?error=google_mail');
        }
        return redirect('/register?notice=google_mailbox');
    }

    private function enroll(array $attributes): User
    {
        $tenant = Tenant::where('slug', config('app.tenant_slug'))->where('status', 'active')->firstOrFail();
        return DB::connection('pgsql')->transaction(function () use ($attributes, $tenant) {
            $user = new User();
            $user->forceFill($attributes + ['current_tenant_id' => $tenant->id, 'terms_accepted_at' => now(), 'terms_version' => '2026-12-11'])->save();
            $this->context->setIdentity($user);
            TenantMembership::create([
                'tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'student',
                'status' => 'active', 'joined_at' => now(),
            ]);
            UserProfile::create([
                'tenant_id' => $tenant->id, 'user_id' => $user->id,
                'visibility' => 'tenant',
            ]);
            AuditTrail::record($user, 'account.enrolled', $user->id);
            return $user;
        });
    }

    private function validInvitation(string $code): bool
    {
        $expected = (string) config('app.tenant_invite_code');
        return strlen($expected) >= 12 && !str_starts_with($expected, 'REPLACE_WITH_') && hash_equals($expected, $code);
    }

    private function passwordRules(): array
    {
        return [
            'bail', 'required', 'string', 'confirmed', 'max:200', Password::min(12)->mixedCase()->numbers()->symbols(),
            function (string $attribute, string $value, Closure $fail) {
                if (config('hashing.driver') === 'bcrypt' && strlen($value) > 72) {
                    $fail('Kata sandi maksimal 72 byte. Karakter seperti emoji dapat memakai beberapa byte.');
                }
            },
        ];
    }
}
