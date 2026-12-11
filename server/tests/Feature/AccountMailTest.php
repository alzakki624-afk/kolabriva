<?php

namespace Tests\Feature;

use App\Exceptions\AccountMailUnavailable;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\RawMessage;
use Tests\TestCase;

class AccountMailTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'pgsql', 'app.tenant_invite_code' => 'TemporaryPilotInvite32',
            'mail.default' => 'array', 'queue.default' => 'sync']);
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        config(['database.default' => 'pgsql_migrator']);
        parent::tearDown();
    }

    private function registerAccount()
    {
        return $this->postJson('/register', [
            'name' => 'Rara', 'email' => 'rara@example.test', 'password' => 'PilotPassword#2026',
            'password_confirmation' => 'PilotPassword#2026', 'invite_code' => 'TemporaryPilotInvite32',
            'terms_accepted' => true,
        ]);
    }

    private function disconnectMail(): void
    {
        Mail::mailer()->setSymfonyTransport(new class extends ArrayTransport {
            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                throw new TransportException('Test transport unavailable.');
            }
        });
    }

    public function test_registration_and_password_reset_recover_from_a_sync_mail_outage(): void
    {
        $this->disconnectMail();
        $this->registerAccount()->assertCreated()->assertJsonPath('message', AccountMailUnavailable::MESSAGE);
        $user = User::where('email', 'rara@example.test')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->get('/email/verify')->assertOk()->assertSee(AccountMailUnavailable::MESSAGE);
        $this->getJson('/api/user')->assertForbidden();
        $this->postJson('/email/verification-notification')->assertStatus(503);

        $mailbox = new ArrayTransport();
        Mail::mailer()->setSymfonyTransport($mailbox);
        $this->postJson('/email/verification-notification')->assertOk()->assertSessionMissing('verification_delivery_unavailable');
        $email = $mailbox->messages()->sole()->getOriginalMessage()->getHtmlBody();
        $this->assertSame(1, preg_match('~href="([^"]*/email/verify/[^"]+)"~', $email, $link));
        $this->get(html_entity_decode($link[1]))->assertRedirect('/app?verified=1');
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
        $this->postJson('/logout')->assertOk();
        Auth::forgetGuards();

        $this->disconnectMail();
        $failed = $this->postJson('/forgot-password', ['email' => $user->email])->assertOk()->json();
        $this->postJson('/forgot-password', ['email' => 'absent@example.test'])->assertOk()->assertExactJson($failed);
        Mail::mailer()->setSymfonyTransport($mailbox);
        $this->travel(61)->seconds();
        $this->postJson('/forgot-password', ['email' => $user->email])->assertOk()->assertExactJson($failed);
        $this->assertCount(2, $mailbox->messages());
        $reset = $mailbox->messages()->last()->getOriginalMessage()->getHtmlBody();
        $this->assertSame(1, preg_match('~href="([^"]*/reset-password\?[^"]+)"~', $reset, $link));
        parse_str(parse_url(html_entity_decode($link[1]), PHP_URL_QUERY), $params);
        $this->postJson('/reset-password', $params + [
            'password' => 'Recovered#2026Pass', 'password_confirmation' => 'Recovered#2026Pass',
        ])->assertOk();
    }

    public function test_account_jobs_are_encrypted_deferred_and_skip_superseded_reset_tokens(): void
    {
        config(['queue.default' => 'database']);
        $this->registerAccount()->assertCreated();
        $user = User::where('email', 'rara@example.test')->sole();
        $token = Password::broker()->createToken($user);
        DB::transaction(function () use ($user, $token) {
            $user->sendPasswordResetNotification($token);
            $this->assertSame(1, DB::table('jobs')->count(), 'Queue insertion must wait for the open transaction.');
        });
        $jobs = DB::table('jobs')->orderBy('id')->pluck('payload');
        $this->assertCount(2, $jobs);
        foreach ($jobs as $raw) {
            $this->assertStringNotContainsString($token, $raw);
            $payload = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame(3, $payload['maxTries']);
            $this->assertSame('30,120', $payload['backoff']);
            $this->assertStringContainsString('SendQueuedNotifications', Crypt::decrypt($payload['data']['command']));
        }
        Password::broker()->createToken($user);
        $worker = Queue::connection('database');
        $worker->pop()->fire();
        $worker->pop()->fire();
        $this->assertSame(0, DB::table('jobs')->count());
        $mail = Mail::mailer()->getSymfonyTransport()->messages()->sole();
        $this->assertStringContainsString('/email/verify/', $mail->getOriginalMessage()->getHtmlBody());
    }
}
