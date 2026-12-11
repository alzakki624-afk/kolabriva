<?php

namespace App\Providers;

use App\Infrastructure\Database\FpmPostgresConnector;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Auth\Notifications\ResetPassword;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (PHP_SAPI === 'fpm-fcgi') {
            $this->app->bind('db.connector.pgsql', FpmPostgresConnector::class);
        }
    }

    public function boot(): void
    {
        // This SPA authenticates through server-side sessions exclusively.
        Sanctum::getAccessTokenFromRequestUsing(static fn () => null);
        ResetPassword::createUrlUsing(function ($user, string $token): string {
            return url('/reset-password?'.http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]));
        });
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('auth', fn (Request $request) => [
            Limit::perMinute(5)->by('auth-email-ip:'.hash('sha256', mb_strtolower(is_string($request->input('email')) ? $request->input('email') : '').'|'.$request->ip())),
            Limit::perMinute(30)->by('auth-ip:'.$request->ip()),
        ]);
        RateLimiter::for('oauth', fn (Request $request) => [
            Limit::perMinute(8)->by('oauth-session:'.$request->session()->getId()),
            Limit::perMinute(120)->by('oauth-ip:'.$request->ip()),
        ]);
        RateLimiter::for('ai', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('task-plan', fn (Request $request) => Limit::perMinutes(10, 3)->by($request->user()->id.'|'.$request->route('publicId')));
        RateLimiter::for('report', fn (Request $request) => Limit::perHour(10)->by($request->user()->id));
        RateLimiter::for('project-write', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('avatar-write', fn (Request $request) => [
            Limit::perMinute(6)->by('account:'.$request->user()->id),
            Limit::perMinute(90)->by('ip:'.$request->ip()),
        ]);
        RateLimiter::for('avatar-read', fn (Request $request) => Limit::perMinute(360)->by($request->user()->id));
        RateLimiter::for('media-upload', fn (Request $request) => Limit::perMinute(20)->by($request->user()->id));
    }
}
