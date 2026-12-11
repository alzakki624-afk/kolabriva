<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AuditTrail
{
    /** Runs inside the same RLS transaction as the domain change. No request bodies or credentials. */
    public static function record(User $actor, string $event, string|int $subject): void
    {
        DB::table('audit_logs')->insert([
            'tenant_id' => $actor->current_tenant_id, 'actor_id' => $actor->id,
            'event' => $event, 'subject' => (string) $subject,
        ]);
    }
}
