<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

final class AdminAccounts
{
    public function query(User $actor): Builder
    {
        return DB::table('users as u')->join('tenant_memberships as m', 'm.user_id', '=', 'u.id')
            ->where('m.tenant_id', $actor->current_tenant_id)->where('u.current_tenant_id', $actor->current_tenant_id)
            ->select('u.id','u.name','u.email','m.role','m.status');
    }

    public function save(Request $request, ?int $id = null): int
    {
        $actor = $request->user();
        $account = $id === null ? null : $this->manageable($actor, $id);
        $presence = $account ? 'sometimes' : 'required';
        $data = $request->validate([
            'name' => [$presence,'string','min:2','max:120'],
            'email' => [$presence,'email:rfc','max:255'],
            'password' => $account ? ['prohibited'] : ['required','string','max:200',Password::min(12)->mixedCase()->numbers()->symbols()],
            'role' => [$presence,'in:student,moderator,campus_admin'], 'status' => [$presence,'in:active,suspended'],
        ]);
        if (isset($data['password']) && strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'Gunakan kata sandi hingga 72 bita.']);
        }
        $now = now();
        $user = array_intersect_key($data, ['name'=>1]);
        if (!empty($data['password'])) {
            $user['password'] = Hash::make($data['password']);
            $user['remember_token'] = Str::random(60);
        }
        $membership = array_intersect_key($data,['role'=>1,'status'=>1]) + ['updated_at'=>$now];
        if ($account) {
            if (isset($data['email']) && Str::lower($data['email']) !== $account->email) {
                throw ValidationException::withMessages(['email'=>'Alamat masuk terikat pada akun ini.']);
            }
            if ($user) DB::table('users')->where('id',$id)->update($user + ['updated_at'=>$now]);
            DB::table('tenant_memberships')->where('tenant_id',$actor->current_tenant_id)->where('user_id',$id)->update($membership);
            return $id;
        }
        try {
            $id = DB::table('users')->insertGetId($user + [
                'email'=>Str::lower(trim($data['email'])),'current_tenant_id'=>$actor->current_tenant_id,
                'created_at'=>$now,'updated_at'=>$now,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email'=>'Email ini sudah digunakan.']);
        }
        DB::table('tenant_memberships')->insert($membership + [
            'tenant_id'=>$actor->current_tenant_id,'user_id'=>$id,'joined_at'=>$now,'created_at'=>$now,
        ]);
        return $id;
    }

    public function suspend(User $actor, int $id): void
    {
        $this->manageable($actor, $id);
        DB::table('tenant_memberships')->where('tenant_id',$actor->current_tenant_id)->where('user_id',$id)
            ->update(['status'=>'suspended','updated_at'=>now()]);
    }

    public function manageable(User $actor, int $id): object
    {
        abort_if($id === $actor->id, 403, 'Kelola profil administrator dari menu profilnya.');
        $query = $this->query($actor)->addSelect('m.joined_at')->where('u.id',$id);
        $member = (clone $query)->firstOrFail();
        abort_if($member->role === 'site_admin', 403, 'Akses administrator dikelola oleh operator institusi.');
        // Lock after the role check. RLS excludes administrative memberships from FOR UPDATE.
        $row = $query->lockForUpdate()->firstOrFail();
        abort_if($row->role === 'site_admin', 403);
        return $row;
    }
}
