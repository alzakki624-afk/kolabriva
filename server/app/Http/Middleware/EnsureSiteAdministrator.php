<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class EnsureSiteAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->canAdminister(), 403);
        DB::connection('pgsql')->selectOne("SELECT set_config('app.admin_route', 'on', true)");
        return $next($request);
    }
}
