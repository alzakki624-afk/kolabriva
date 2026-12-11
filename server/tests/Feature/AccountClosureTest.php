<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AccountClosureCode;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountClosureTest extends TestCase
{
    use DatabaseMigrations;

    private User $user;
    private User $peer;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'pgsql']);
        Notification::fake();
        $db = DB::connection('pgsql_migrator');
        $tenant = $db->table('tenants')->insertGetId([
            'public_id' => (string) Str::uuid(), 'name' => 'Synthetic closure pilot', 'slug' => 'closure-test',
        ]);
        $this->user = User::forceCreate([
            'name' => 'Member', 'email' => 'member@example.test', 'email_verified_at' => now(),
            'google_id' => 'synthetic-google-subject', 'current_tenant_id' => $tenant,
        ]);
        $this->peer = User::forceCreate([
            'name' => 'Peer', 'email' => 'peer@example.test', 'email_verified_at' => now(),
            'password' => 'SyntheticPilot#234', 'current_tenant_id' => $tenant,
        ]);
        foreach ([$this->user, $this->peer] as $user) {
            DB::transaction(function () use ($user, $tenant) {
                app(TenantContext::class)->setIdentity($user);
                DB::table('tenant_memberships')->insert(['tenant_id' => $tenant, 'user_id' => $user->id, 'status' => 'active', 'role' => 'student']);
                DB::table('user_profiles')->insert(['tenant_id' => $tenant, 'user_id' => $user->id, 'bio' => 'Synthetic private bio']);
            });
        }
        $this->actingAs($this->user, 'web');
    }

    protected function tearDown(): void
    {
        config(['database.default' => 'pgsql_migrator']);
        parent::tearDown();
    }

    private function sendCode(User $user): string
    {
        $this->post('/account/closure/challenge')->assertRedirect('/account/closure');
        $this->withCookie(config('session.cookie'), session()->getId());
        return Notification::sent($user, AccountClosureCode::class)->last()->code;
    }

    public function test_email_step_up_consent_and_operator_anonymization(): void
    {
        $code = $this->sendCode($this->user);
        $this->post('/account/closure/confirm', ['code' => $code])->assertSessionHasErrors('confirm_closure');
        $this->assertFalse($this->user->fresh()->is_suspended);
        $this->actingAs($this->peer, 'web');
        $this->post('/account/closure/confirm', ['code' => $code, 'confirm_closure' => true])->assertSessionHasErrors('code');
        $this->actingAs($this->user, 'web');
        $this->post('/account/closure/confirm', ['code' => $code, 'confirm_closure' => true])->assertRedirect('/account/closure/received');
        $this->assertGuest('web');
        $this->assertTrue($this->user->fresh()->is_suspended);
        $reference = session('closure_receipt');
        $this->get('/account/closure/received')->assertOk()->assertSee($reference);
        $this->actingAs($this->user->fresh(), 'web')->get('/app')->assertRedirect('/login');
        $this->assertGuest('web');

        // The HTTP role cannot inspect or settle requests even when the applicant is known.
        DB::transaction(function () use ($reference) {
            app(TenantContext::class)->setIdentity($this->user);
            $this->assertFalse(DB::table('account_closure_requests')->where('public_id', $reference)->exists());
            $this->assertSame(0, DB::table('account_closure_requests')->where('public_id', $reference)->update(['status' => 'anonymized']));
        });
        $options = ['reference' => $reference, '--operator' => 'pilot-reviewer', '--note' => 'Synthetic review record'];
        $this->artisan('kolabriva:account-closure', $options + ['--action' => 'retain'])->assertSuccessful();
        $this->assertSame('member@example.test', $this->user->fresh()->email);
        $this->artisan('kolabriva:account-closure', $options + ['--action' => 'anonymize'])->assertSuccessful();
        $this->artisan('kolabriva:account-closure', $options + ['--action' => 'anonymize'])->assertFailed();
        $closed = $this->user->fresh();
        $this->assertTrue($closed->is_suspended);
        $this->assertNull($closed->google_id);
        $this->assertStringEndsWith('@account.invalid', $closed->email);
        $this->assertNull($closed->password);
        $this->assertFalse($this->peer->fresh()->is_suspended);
        $case = DB::connection('pgsql_migrator')->table('account_closure_requests')->where('public_id', $reference)->first();
        $this->assertSame('anonymized', $case->status);
        $history = json_decode($case->dispositions, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(['retain', 'anonymize'], array_column($history, 'action'));
        foreach ([$this->user, $this->peer] as $member) {
            DB::transaction(function () use ($member) {
                app(TenantContext::class)->setIdentity($member);
                $this->assertSame($member->is($this->peer), DB::table('user_profiles')->where('user_id', $member->id)->exists());
            });
        }
    }

    public function test_expired_codes_leave_password_accounts_active_and_allow_resend(): void
    {
        $this->actingAs($this->peer, 'web');
        $this->get('/account/closure')->assertOk();
        $code = $this->sendCode($this->peer);
        $this->travel(11)->minutes();
        $this->post('/account/closure/confirm', ['code' => $code, 'confirm_closure' => true])->assertSessionHasErrors('code');
        $this->assertFalse($this->peer->fresh()->is_suspended);
        $this->assertDatabaseCount('account_closure_requests', 0, 'pgsql_migrator');
        $this->sendCode($this->peer);
        $this->assertTrue(session('account_closure_challenge.expires') > now()->timestamp);
        $this->assertArrayNotHasKey('code', session('account_closure_challenge'));
        Auth::guard('web')->logout();
        $this->get('/account/closure')->assertRedirect('/login');
    }
}
