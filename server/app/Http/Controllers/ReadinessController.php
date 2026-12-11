<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReadinessController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            $ready = Cache::remember('health:runtime:2', 3, static function (): bool {
                $role = DB::connection('pgsql')->selectOne(<<<'SQL'
                    SELECT NOT rolsuper AND NOT rolbypassrls
                        AND (SELECT count(*) = 4
                             FROM pg_class
                             WHERE relnamespace = 'public'::regnamespace
                               AND relname IN ('appearance_preferences', 'account_closure_requests', 'project_events', 'portfolio_records')
                               AND relrowsecurity AND relforcerowsecurity
                               AND relowner <> pg_roles.oid)
                        AND EXISTS (SELECT 1 FROM pg_policies WHERE schemaname = 'public'
                                    AND tablename = 'portfolio_records' AND policyname = 'portfolio_read_share') AS ready
                    FROM pg_roles WHERE rolname = current_user
                SQL);

                return (bool) $role?->ready;
            });
        } catch (Throwable) {
            $ready = false;
        }

        return response()->json(['ready' => $ready], $ready ? 200 : 503)
            ->header('Cache-Control', 'no-store');
    }
}
