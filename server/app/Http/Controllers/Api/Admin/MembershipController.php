<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAccounts;
use App\Services\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class MembershipController extends Controller
{
    public function removed(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:160', 'page' => 'sometimes|integer|min:1']);
        $tenant = $request->user()->current_tenant_id;
        $query = DB::table('removed_memberships as a')->join('users as u', 'u.id', '=', 'a.user_id')
            ->where('a.tenant_id', $tenant)->where('u.current_tenant_id', $tenant);
        if ($request->filled('q')) {
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($request->query('q'))).'%';
            $query->where(fn ($q) => $q->where('u.name', 'ilike', $term)->orWhere('u.email', 'ilike', $term));
        }
        return $query->select(['u.id', 'u.name', 'u.email', 'a.previous_role as role', 'a.previous_status', 'a.removed_at'])
            ->selectRaw("'removed' AS status")->orderByDesc('a.removed_at')->orderBy('u.id')->paginate(20);
    }

    private function lock(int $tenant, int $userId): void
    {
        // Serialize remove/restore across the interval when there is no membership row to lock.
        DB::selectOne('SELECT pg_advisory_xact_lock(hashtextextended(?,0))', ["membership:{$tenant}:{$userId}"]);
    }

    public function remove(Request $request, int $userId, AdminAccounts $accounts)
    {
        $actor = $request->user();
        $keys = ['tenant_id' => $actor->current_tenant_id, 'user_id' => $userId];
        $this->lock($actor->current_tenant_id, $userId);
        abort_if(DB::table('removed_memberships')->where($keys)->exists(), 409, 'Anggota sudah dikeluarkan.');
        $member = $accounts->manageable($actor, $userId);
        DB::table('removed_memberships')->insert($keys + ['previous_role' => $member->role,
            'previous_status' => $member->status, 'joined_at' => $member->joined_at]);
        abort_unless(DB::table('tenant_memberships')->where($keys)->delete(), 409, 'Keanggotaan sudah berubah.');
        AuditTrail::record($actor, 'admin.membership.removed', $userId);
        return response()->noContent();
    }

    public function restore(Request $request, int $userId)
    {
        $actor = $request->user();
        abort_if($actor->getKey() === $userId, 403);
        $keys = ['tenant_id' => $actor->current_tenant_id, 'user_id' => $userId];
        $this->lock($actor->current_tenant_id, $userId);
        $user = DB::table('users')->where('current_tenant_id', $actor->current_tenant_id)->where('id', $userId)
            ->lockForUpdate()->firstOrFail(['id', 'is_suspended']);
        abort_if($user->is_suspended, 409, 'Akun sedang ditutup atau dinonaktifkan.');
        abort_if(DB::table('tenant_memberships')->where($keys)->exists(), 409, 'Akun sudah memiliki keanggotaan.');
        $archive = DB::table('removed_memberships')->where($keys)->firstOrFail();
        DB::table('tenant_memberships')->insert($keys + ['role' => $archive->previous_role,
            'status' => $archive->previous_status, 'joined_at' => $archive->joined_at, 'created_at' => now(), 'updated_at' => now()]);
        abort_unless(DB::table('removed_memberships')->where($keys)->delete(), 409, 'Arsip keanggotaan sudah berubah.');
        AuditTrail::record($actor, 'admin.membership.restored', $userId);
        return response()->json(['id' => $userId, 'role' => $archive->previous_role, 'status' => $archive->previous_status]);
    }
}
