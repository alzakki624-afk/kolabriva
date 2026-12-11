<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserConnection;
use App\Services\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BlockController extends Controller
{
    public function index(Request $request)
    {
        return DB::table('user_blocks as b')->join('users as u', 'u.id', '=', 'b.blocked_id')
            ->where('b.blocker_id', $request->user()->id)->orderBy('u.name')->get(['u.id','u.name']);
    }

    public function store(Request $request, int $userId)
    {
        $user = $request->user();
        abort_if($user->id === $userId, 422, 'Pilih pengguna lain.');
        $user->lockPair($userId);
        User::whereKey($userId)->where('current_tenant_id', $user->current_tenant_id)
            ->whereNotNull('email_verified_at')->firstOrFail();
        $inserted = DB::table('user_blocks')->insertOrIgnore([
            'tenant_id' => $user->current_tenant_id, 'blocker_id' => $user->id, 'blocked_id' => $userId,
        ]);
        UserConnection::where(fn ($q) => $q->where('requester_id', $user->id)->where('addressee_id', $userId))
            ->orWhere(fn ($q) => $q->where('requester_id', $userId)->where('addressee_id', $user->id))->delete();
        if ($inserted) {
            AuditTrail::record($user, 'block.created', $userId);
        }
        return response()->noContent();
    }

    public function destroy(Request $request, int $userId)
    {
        $user = $request->user();
        $user->lockPair($userId);
        DB::table('user_blocks')->where('blocker_id', $user->id)->where('blocked_id', $userId)->delete();
        return response()->noContent();
    }
}
