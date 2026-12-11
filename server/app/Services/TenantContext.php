<?php

namespace App\Services;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

class TenantContext
{
    public function run(User $user, Closure $operation): mixed
    {
        abort_unless(!$user->is_suspended && $user->current_tenant_id, 403, 'Akun belum memiliki akses institusi aktif.');

        $connection = DB::connection('pgsql');
        return $connection->transaction(function () use ($user, $operation, $connection) {
            $this->setIdentity($user);
            $active = $connection->table('tenant_memberships as m')
                ->join('tenants as t', 't.id', '=', 'm.tenant_id')
                ->where('m.tenant_id', $user->current_tenant_id)
                ->where('m.user_id', $user->getKey())
                ->where('m.status', 'active')
                ->where('t.status', 'active')->exists();

            abort_unless($active, 403, 'Keanggotaan institusi belum aktif.');
            return $operation();
        });
    }

    /** Only call inside a transaction, including when creating a user's first membership. */
    public function setIdentity(User $user): void
    {
        DB::connection('pgsql')->select(
            "SELECT set_config('app.user_id', ?, true), set_config('app.tenant_id', ?, true)",
            [(string) $user->getKey(), (string) $user->current_tenant_id]
        );
    }
}
