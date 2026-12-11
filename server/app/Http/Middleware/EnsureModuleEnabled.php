<?php

namespace App\Http\Middleware;

use App\Domain\Admin\CampusModules;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class EnsureModuleEnabled
{
    public function __construct(private CampusModules $modules, private TenantContext $context) {}

    public function handle(Request $request, Closure $next, string ...$keys): Response
    {
        $user = $request->user();
        $check = fn () => $this->modules->allows($user, $keys);
        // AI and matcher calls must release the database transaction before contacting a provider.
        $allowed = DB::connection('pgsql')->transactionLevel() > 0 ? $check() : $this->context->run($user,$check);
        abort_unless($allowed, 404, 'Modul ini sedang tidak tersedia di kampusmu.');
        return $next($request);
    }
}
