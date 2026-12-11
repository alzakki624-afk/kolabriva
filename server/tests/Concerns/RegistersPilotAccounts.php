<?php

namespace Tests\Concerns;

use App\Models\User;
use App\Notifications\VerifyAccountEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

trait RegistersPilotAccounts
{
    private function student(string $name): User
    {
        Auth::guard('web')->logout();
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $email = strtolower($name).'@example.test';
        $this->postJson('/register', [
            'name' => $name, 'email' => $email, 'password' => 'PilotPassword#2026',
            'password_confirmation' => 'PilotPassword#2026', 'invite_code' => 'TemporaryPilotInvite32', 'terms_accepted' => true,
        ])->assertCreated();
        $user = User::where('email', $email)->firstOrFail();
        Notification::assertSentTo($user, VerifyAccountEmail::class);
        $this->getJson('/api/user')->assertForbidden();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(10), [
            'id' => $user->id, 'hash' => sha1($email),
        ]);
        $this->get($url)->assertRedirect('/app?verified=1');
        return $user->refresh();
    }

    private function switchTo(User $user): void
    {
        Auth::forgetGuards();
        $this->actingAs($user, 'web');
    }

    private function role(User $user, string $role): void
    {
        $db = DB::connection('pgsql_migrator');
        $db->transaction(function () use ($user, $role, $db) {
            $db->selectOne("SELECT set_config('app.tenant_id',?,true),set_config('app.user_id',?,true)",
                [(string) $user->current_tenant_id, (string) $user->id]);
            $this->assertSame(1, $db->table('tenant_memberships')->where('user_id', $user->id)->update(['role' => $role]));
        });
    }
}
