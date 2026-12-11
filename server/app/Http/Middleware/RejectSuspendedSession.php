<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RejectSuspendedSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        if (!$guard->user()?->is_suspended) {
            return $next($request);
        }
        $guard->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return $request->expectsJson()
            ? response()->json(['message' => 'Sesi akun telah ditutup.'], 401)
            : redirect('/login');
    }
}
