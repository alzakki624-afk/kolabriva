<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use App\Notifications\ResetAccountPassword;
use App\Notifications\ConfirmGoogleMailbox;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;
use Tests\Concerns\RegistersPilotAccounts;

class CollaborationFlowTest extends TestCase
{
    use DatabaseMigrations, RegistersPilotAccounts;

    protected function setUp(): void
    {
        parent::setUp();
        // Migrations own the schema. Every HTTP request in these tests uses the restricted application role.
        config(['database.default' => 'pgsql', 'app.tenant_invite_code' => 'TemporaryPilotInvite32',
            'services.matcher.url' => '', 'services.matcher.key' => '']);
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
    }

    protected function tearDown(): void
    {
        config(['database.default' => 'pgsql_migrator']);
        parent::tearDown();
    }


    public function test_project_connection_workspace_and_portfolio_lifecycle_as_runtime_role(): void
    {
        $role = DB::selectOne('SELECT rolsuper, rolbypassrls FROM pg_roles WHERE rolname = current_user');
        $this->assertFalse($role->rolsuper);
        $this->assertFalse($role->rolbypassrls);
        $owner = $this->student('Nadia');
        $partner = $this->student('Bima');
        $invitee = $this->student('Rani');
        $this->switchTo($partner);
        $this->patchJson('/api/profile', ['skills' => ['Fotografi'], 'availability' => ['hours_per_week' => 6]])->assertOk();
        $this->switchTo($owner);
        $this->getJson('/api/people?q=foto')->assertOk()->assertJsonPath('0.name', 'Bima');
        $this->postJson("/api/people/{$partner->id}/connect")->assertCreated();
        $this->switchTo($partner);
        $connection = $this->getJson('/api/connections')->assertOk()->json('0.id');
        $this->postJson("/api/connections/$connection/accept")->assertOk();

        $this->switchTo($owner);
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('0.type', 'connection_accepted');
        $project = $this->postJson('/api/projects', [
            'title' => 'Dokumentasi kegiatan UKM', 'summary' => 'Tim publikasi mencari fotografer mahasiswa.',
            'description' => 'Siapkan dokumentasi kegiatan UKM dan susun album foto bersama anggota tim.',
            'category' => 'event', 'project_type' => 'organization', 'compensation_type' => 'unpaid',
            'location_mode' => 'on_site', 'skills' => ['Fotografi'], 'member_limit' => 3,
            'deadline' => now()->addWeek()->toDateString(),
        ])->assertCreated()->json('public_id');
        $this->getJson("/api/projects/$project/candidates")->assertOk()->assertJsonPath('0.user_id', $partner->id);
        $this->getJson('/api/dashboard?days=14')->assertOk()->assertJsonCount(14, 'activity')
            ->assertJsonPath('totals.connections', 1)->assertJsonPath('upcoming.0.public_id', $project);
        $this->switchTo($partner);
        $application = $this->postJson("/api/projects/$project/apply", ['message' => 'Saya siap membantu.'])
            ->assertCreated()->json('application.public_id');
        $this->getJson("/api/projects/$project")->assertOk()->assertJsonPath('my_application.status', 'pending');
        $this->switchTo($owner);
        $this->postJson("/api/applications/$application/accept")->assertOk();
        $this->postJson("/api/projects/$project/invite", ['user_id' => $invitee->id])->assertOk();
        $this->switchTo($invitee);
        $this->postJson("/api/projects/$project/accept-invitation")->assertOk();
        $this->switchTo($partner);
        $task = $this->postJson("/api/projects/$project/tasks", ['title' => 'Pilih foto utama'])->assertCreated()->json('id');
        $this->postJson("/api/projects/$project/comments", ['body' => 'Foto sudah dipilih.'])->assertCreated();
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('activity.6.count', 2);
        $this->switchTo($owner);
        $this->postJson("/api/projects/$project/complete")->assertConflict();
        $this->patchJson("/api/tasks/$task", ['status' => 'done'])->assertOk();
        $this->postJson("/api/projects/$project/complete")->assertOk()->assertJsonPath('records_created', 3);
        $this->switchTo($partner);
        $this->getJson('/api/portfolio')->assertOk()->assertJsonPath('data.0.verification_status', 'verified');
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('totals.completed_projects', 1)->assertJsonPath('totals.verified', 1);
        $this->deleteJson("/api/connections/$connection")->assertNoContent();
    }

    public function test_dashboard_first_paint_contains_only_visible_directory_rows(): void
    {
        $owner = $this->student('Tari');
        $viewer = $this->student('Ayu');
        $this->switchTo($owner);
        $id = $this->postJson('/api/projects', [
            'title' => 'Album dokumentasi kampus', 'summary' => 'Dokumentasi kegiatan mahasiswa.',
            'description' => 'Foto kegiatan kampus dikurasi bersama dan disusun menjadi album kegiatan.',
            'category' => 'event', 'project_type' => 'organization', 'compensation_type' => 'unpaid',
            'location_mode' => 'on_site', 'skills' => ['Fotografi'], 'member_limit' => 3,
            'deadline' => now()->addWeek()->toDateString(),
        ])->assertCreated()->json('public_id');

        $this->switchTo($viewer);
        $page = $this->get('/app')->assertOk();
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $snapshot = $page->viewData('dashboardProjects');
        $directory = $this->getJson('/api/projects?per_page=4')->assertOk()->json('data');
        $this->assertSame(array_column($directory, 'public_id'), array_column($snapshot, 'public_id'));
        $card = collect($snapshot)->firstWhere('public_id', $id);
        $this->assertSame(['public_id', 'title', 'category', 'owner', 'deadline', 'members_count'], array_keys($card));
        $this->assertSame(['name' => $owner->name], $card['owner']);
        $this->assertSame(1, $card['members_count']);
        $this->get('/app/people')->assertOk()->assertViewMissing('dashboardProjects');
        $this->get('/app?project='.$id)->assertOk()->assertViewMissing('dashboardProjects');

        $this->switchTo($owner);
        $this->postJson("/api/people/{$viewer->id}/block")->assertNoContent();
        $this->switchTo($viewer);
        $this->getJson('/api/projects?q=Album')->assertOk()->assertJsonMissing(['public_id' => $id]);
        $this->get('/app')->assertOk()->assertViewHas('dashboardProjects',
            fn (array $rows) => !in_array($id, array_column($rows, 'public_id'), true));
    }

    public function test_ai_history_is_personal_and_provider_failure_preserves_the_question(): void
    {
        $first = $this->student('Aini');
        $other = $this->student('Putra');
        $this->switchTo($first);
        config(['services.ai.key' => 'test-key', 'services.ai.base_url' => 'https://provider.example.test/v1']);
        Http::fakeSequence()
            ->push(['choices' => [['message' => ['content' => 'Tentukan tujuan dan jadwal.']]]])
            ->pushStatus(503);
        $conversation = $this->postJson('/api/ai/chat', ['message' => 'Bantu susun brief.'])
            ->assertOk()->assertJsonPath('reply.content', 'Tentukan tujuan dan jadwal.')->json('conversation_id');
        $this->postJson('/api/ai/chat', ['conversation_id' => $conversation, 'message' => 'Buat jadwal empat pekan.'])
            ->assertStatus(503)->assertJsonPath('conversation_id', $conversation);
        $this->getJson('/api/ai/conversations')->assertOk()->assertJsonCount(3, '0.messages');
        $this->switchTo($other);
        $this->getJson('/api/ai/conversations')->assertOk()->assertExactJson([]);
        $this->switchTo($first);
        $this->deleteJson("/api/ai/conversations/$conversation")->assertNoContent();
        $this->getJson('/api/ai/conversations')->assertOk()->assertExactJson([]);
    }

    public function test_email_password_reset_and_weak_password_validation(): void
    {
        $account = $this->student('Hasna');
        $this->postJson('/logout')->assertOk();
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->postJson('/login', ['email' => $account->email, 'password' => 'a1!'])->assertUnprocessable();
        $this->postJson('/forgot-password', ['email' => $account->email])->assertOk();
        $token = Notification::sent($account, ResetAccountPassword::class)->sole()->token;
        $newPassword = 'UpdatedPassword#2026';
        $this->postJson('/reset-password', [
            'email' => $account->email, 'token' => $token,
            'password' => $newPassword, 'password_confirmation' => $newPassword,
        ])->assertOk();
        $this->postJson('/login', ['email' => $account->email, 'password' => $newPassword])
            ->assertOk()->assertJsonPath('user.email', $account->email);
    }

    public function test_google_enrollment_uses_verified_subject_and_invitation(): void
    {
        $google = (new GoogleUser())->setRaw(['email_verified' => true])->map([
            'id' => 'google-subject-716', 'email' => 'nadira@example.test', 'name' => 'Nadira',
        ]);
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->twice()->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->twice()->andReturn($provider);
        $this->get('/auth/google/callback')->assertRedirect('/register?error=invite_required');
        $this->withSession(['google_invitation_verified' => true, 'google_terms_accepted' => true])
            ->get('/auth/google/callback')->assertRedirect('/register?notice=google_mailbox');
        $this->assertGuest();
        $this->assertFalse(User::where('email', 'nadira@example.test')->exists());
        $notice = Notification::sent(new AnonymousNotifiable(), ConfirmGoogleMailbox::class)->sole();
        $proof = session('google_mailbox_proof');
        $this->withSession(['google_mailbox_proof' => null])->get($notice->url)->assertRedirect('/login?error=google_proof');
        $this->assertGuest();
        $this->withSession(['google_mailbox_proof' => $proof]);
        $this->get($notice->url)->assertRedirect('/app');
        $this->getJson('/api/user')->assertOk()->assertJsonPath('email', 'nadira@example.test');
    }

    public function test_google_links_only_authoritative_addresses_and_never_replaces_a_linked_subject(): void
    {
        $account = $this->student('Salsa');
        $this->postJson('/logout')->assertOk();
        Auth::forgetGuards();
        $identity = fn ($sub, $email, $raw = []) => (new GoogleUser())
            ->setRaw(['email_verified' => true] + $raw)->map(['id' => $sub, 'email' => $email, 'name' => 'Salsa']);
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->times(5)->andReturn(
            $identity('subject-first', $account->email),
            $identity('subject-first', $account->email, ['hd' => 'example.test']),
            $identity('subject-other', $account->email, ['hd' => 'example.test']),
            $identity('subject-first', 'renamed@thirdparty.test'),
            $identity('subject-first', $account->email),
        );
        Socialite::shouldReceive('driver')->with('google')->times(5)->andReturn($provider);

        $this->get('/auth/google/callback')->assertRedirect('/login?error=google_local');
        $this->assertGuest();
        $this->assertNull($account->refresh()->google_id);
        $this->get('/auth/google/callback')->assertRedirect('/app');
        $this->assertSame('subject-first', $account->refresh()->google_id);
        $this->postJson('/logout')->assertOk();
        Auth::forgetGuards();
        $this->get('/auth/google/callback')->assertRedirect('/login?error=google_local');
        $this->assertGuest();
        $this->assertSame('subject-first', $account->refresh()->google_id);
        $this->get('/auth/google/callback')->assertRedirect('/app');
        $this->assertAuthenticatedAs($account);
        $this->postJson('/logout')->assertOk();
        Auth::forgetGuards();
        DB::table('users')->where('id', $account->id)->update(['is_suspended' => true]);
        $this->get('/auth/google/callback')->assertRedirect('/login?error=google');
        $this->assertGuest();
    }

    public function test_google_new_gmail_account_requires_verified_claim_and_skips_mailbox_challenge(): void
    {
        $profile = ['id' => 'synthetic-gmail-sub', 'email' => 'kolabriva-fixture@gmail.com', 'name' => 'Sintetis'];
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->twice()->andReturn(
            (new GoogleUser())->setRaw(['email_verified' => false])->map($profile),
            (new GoogleUser())->setRaw(['email_verified' => true])->map($profile),
        );
        Socialite::shouldReceive('driver')->with('google')->twice()->andReturn($provider);
        $consent = ['google_invitation_verified' => true, 'google_terms_accepted' => true];
        $this->withSession($consent)->get('/auth/google/callback')->assertRedirect('/login?error=google_unverified');
        $this->assertGuest();
        $this->withSession($consent)->get('/auth/google/callback')->assertRedirect('/app');
        $user = User::where('google_id', $profile['id'])->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasVerifiedEmail());
        Notification::assertNotSentTo(new AnonymousNotifiable(), ConfirmGoogleMailbox::class);
    }

    public function test_project_decisions_private_reports_blocks_and_visibility(): void
    {
        $owner = $this->student('Intan');
        $student = $this->student('Yoga');
        $moderator = $this->student('Dewi');
        $this->switchTo($owner);
        $project = $this->postJson('/api/projects', [
            'title'=>'Kualitas udara kampus', 'summary'=>'Kolaborasi untuk mengolah data kualitas udara.',
            'description'=>'Kumpulkan data kualitas udara dari pengamatan lapangan dan susun hasil analisis.',
            'category'=>'research','project_type'=>'research','compensation_type'=>'unpaid',
            'location_mode'=>'hybrid','skills'=>['Analisis'],'member_limit'=>3,
        ])->assertCreated()->json('public_id');
        $this->switchTo($student);
        $application = $this->postJson("/api/projects/$project/apply")->assertCreated()->json('application.public_id');
        $this->getJson('/api/projects/mine?tab=pending')->assertOk()->assertJsonPath('total',1);
        $this->switchTo($owner);
        $this->postJson("/api/applications/$application/decline")->assertOk();
        $this->postJson("/api/projects/$project/invite", ['user_id'=>$student->id])->assertOk();
        $this->switchTo($student);
        $this->postJson("/api/projects/$project/decline-invitation")->assertOk();
        $this->getJson('/api/projects/mine?tab=pending')->assertOk()->assertJsonPath('total',0);
        $this->getJson('/api/projects?skill=analisis&mode=hybrid&status=open&sort=title')->assertOk()->assertJsonPath('total',1);
        $this->getJson('/api/projects?q=riset&per_page=3')->assertOk()->assertJsonPath('data.0.public_id', $project);
        $this->getJson('/api/projects?q=analisis&per_page=3')->assertOk()->assertJsonPath('data.0.public_id', $project);
        $this->getJson('/api/people?per_page=1')->assertOk()->assertJsonCount(1);
        $this->getJson('/api/notifications')->assertOk()->assertJsonFragment(['type'=>'application_rejected']);
        $case = $this->postJson('/api/reports', ['target_type'=>'project','target_id'=>$project,'reason'=>'spam'])
            ->assertCreated()->json('public_id');
        $this->getJson('/api/reports')->assertOk()->assertJsonPath('data.0.public_id',$case);
        $this->getJson('/api/moderation/reports')->assertForbidden();
        $this->switchTo($owner);
        $this->getJson('/api/reports')->assertOk()->assertJsonPath('total',0);

        $this->artisan('kolabriva:moderator', ['tenant'=>config('app.tenant_slug'),'email'=>$moderator->email])->assertSuccessful();
        $this->switchTo($moderator);
        $this->getJson('/api/user')->assertOk()->assertJsonPath('can_moderate',true);
        $this->getJson('/api/moderation/reports')->assertOk()->assertJsonPath('data.0.public_id',$case);
        $this->patchJson("/api/moderation/reports/$case", ['status'=>'resolved','note'=>'Pemeriksaan konten selesai.'])->assertOk();
        app(\App\Services\TenantContext::class)->run($moderator, function () use ($case) {
            $this->assertSame(1, DB::table('audit_logs')->where('event','report.resolved')->where('subject',$case)->count());
        });
        $this->switchTo($student);
        $this->getJson('/api/reports')->assertOk()->assertJsonPath('data.0.status','resolved');
        $this->getJson('/api/notifications')->assertOk()->assertJsonFragment(['type'=>'report_review']);
        $record = $this->postJson('/api/portfolio', [
            'title'=>'Catatan riset', 'description'=>'Ringkasan kontribusi riset lapangan.', 'skills'=>['Analisis'],'visibility'=>'tenant',
        ])->assertCreated()->json('public_id');
        $this->switchTo($owner);
        $this->getJson("/api/people/{$student->id}")->assertOk()->assertJsonCount(1,'portfolio');
        $this->switchTo($student);
        $this->patchJson("/api/portfolio/$record", ['visibility'=>'private'])->assertOk();
        $this->switchTo($owner);
        $this->getJson("/api/people/{$student->id}")->assertOk()->assertJsonCount(0,'portfolio');
        $this->postJson("/api/people/{$student->id}/block")->assertNoContent();
        $this->getJson('/api/blocks')->assertOk()->assertJsonPath('0.id',$student->id);
        $this->switchTo($student);
        $this->getJson('/api/people?q=Intan')->assertOk()->assertExactJson([]);
        $this->postJson("/api/people/{$owner->id}/connect")->assertNotFound();
        $this->switchTo($owner);
        $this->deleteJson("/api/people/{$student->id}/block")->assertNoContent();
        $this->postJson("/api/people/{$student->id}/connect")->assertCreated();
    }

    public function test_owner_reviews_ai_plan_before_saving_selected_tasks_once(): void
    {
        $owner = $this->student('Raka');
        $outsider = $this->student('Mira');
        $this->switchTo($owner);
        $project = $this->postJson('/api/projects', [
            'title'=>'Catatan internal untuk tim', 'summary'=>'Ringkasan pribadi yang tidak dikirim ke provider.',
            'description'=>'Brief dengan kontak contoh: kontak@example.test dan nama penanggung jawab.',
            'category'=>'event','project_type'=>'organization','compensation_type'=>'unpaid',
            'location_mode'=>'hybrid','skills'=>['Informasi rahasia'],'member_limit'=>3,
        ])->assertCreated()->json('public_id');
        $path = "/api/projects/$project/task-plan";
        $suggestions = [
            ['title'=>'Susun agenda','details'=>'Rincikan urutan kegiatan.','role'=>'Koordinator','estimated_hours'=>2,'depends_on'=>null],
            ['title'=>'Siapkan materi','details'=>'Kumpulkan materi sesuai agenda.','role'=>'Editor','estimated_hours'=>3,'depends_on'=>1],
            ['title'=>'Rancang poster','details'=>'Siapkan desain publikasi.','role'=>'Desainer','estimated_hours'=>4,'depends_on'=>null],
        ];
        config(['services.ai.key'=>'test-key','services.ai.base_url'=>'https://provider.example.test/v1']);
        $providerResponse = ['choices'=>[['message'=>['content'=>json_encode(['tasks'=>$suggestions])]]]];
        Http::fake(function ($request) use ($providerResponse) {
            $this->assertSame(0, DB::transactionLevel(), 'Provider calls must run outside PostgreSQL transactions.');
            foreach (['Raka','kontak@example.test','Catatan internal','Informasi rahasia'] as $private) {
                $this->assertStringNotContainsString($private, $request->body());
            }
            return Http::response($providerResponse);
        });
        $this->switchTo($outsider);
        $this->postJson($path)->assertForbidden();
        Http::assertNothingSent();
        $this->switchTo($owner);
        $goal = 'Siapkan katalog foto produk UMKM.';
        $proposal = $this->postJson($path, ['goal'=>$goal, 'goal_approved'=>true])->assertOk()->assertJsonCount(3,'tasks')->json();
        Http::assertSent(fn ($sent) => str_contains($sent->body(), $goal));
        $this->getJson("/api/projects/$project")->assertJsonCount(0,'tasks');
        $tasks = array_slice($proposal['tasks'], 0, 2);
        $tasks[0]['title'] = 'Susun agenda lokakarya';
        $tasks[0]['assigned_to'] = $owner->id;
        $tasks[1]['assigned_to'] = $outsider->id;
        $this->postJson($path.'/apply', ['proposal'=>$proposal['proposal'],'tasks'=>$tasks])->assertUnprocessable();
        $this->getJson("/api/projects/$project")->assertJsonCount(0,'tasks');
        $tasks[1]['assigned_to'] = null;
        $body = ['proposal'=>$proposal['proposal'],'tasks'=>$tasks];
        $ids = $this->postJson($path.'/apply',$body)->assertCreated()->assertJsonPath('replayed',false)->json('task_ids');
        $this->postJson($path.'/apply',$body)->assertOk()->assertJsonPath('replayed',true)->assertJsonPath('task_ids',$ids);
        $detail = $this->getJson("/api/projects/$project")->assertOk()->assertJsonCount(2,'tasks')->json('tasks');
        $byId = collect($detail)->keyBy('id');
        $this->assertSame('Susun agenda lokakarya', $byId[$ids[0]]['title']);
        $this->assertSame($ids[0], $byId[$ids[1]]['planning_notes']['depends_on']);
        $body['tasks'][0]['title'] = 'Versi berbeda setelah konfirmasi';
        $this->postJson($path.'/apply',$body)->assertConflict();
        $this->postJson($path)->assertOk();
        $this->postJson($path)->assertOk();
        $this->postJson($path)->assertStatus(429);
        $this->getJson("/api/projects/$project")->assertJsonCount(2,'tasks');
    }

    public function test_private_draft_publication_work_review_completion_and_archive(): void
    {
        $owner = $this->student('Farah');
        $member = $this->student('Azka');
        $this->switchTo($owner);
        $id = $this->postJson('/api/project-drafts',['title'=>'Katalog'])->assertCreated()->json('public_id');
        $path = '/api/projects/'.$id;
        $this->patchJson($path.'/draft',['title'=>'Katalog baru'])->assertOk();
        $this->getJson($path)->assertJsonPath('workflow_stage','draft');
        $this->postJson($path.'/publish',['title'=>'Katalog baru'])->assertUnprocessable();
        $this->switchTo($member);
        $this->getJson($path)->assertNotFound();
        $this->getJson('/api/projects')->assertJsonPath('total',0);
        $this->switchTo($owner);
        $this->postJson($path.'/publish',[
            'title'=>'Katalog produk UMKM','summary'=>'Tim mengerjakan katalog foto produk UMKM.',
            'description'=>'Ambil foto produk lalu siapkan katalog yang dapat ditinjau oleh pemilik proyek.',
            'category'=>'media','project_type'=>'collaboration','compensation_type'=>'unpaid','location_mode'=>'hybrid',
            'skills'=>['Fotografi'],'member_limit'=>3,
        ])->assertOk()->assertJsonPath('status','open');
        $this->postJson($path.'/stage',['stage'=>'reviewing'])->assertOk();
        $this->postJson($path.'/stage',['stage'=>'forming_team'])->assertOk();
        $this->postJson($path.'/invite',['user_id'=>$member->id])->assertOk();
        $this->switchTo($member);
        $this->postJson($path.'/accept-invitation')->assertOk();
        $this->postJson($path.'/stage',['stage'=>'active'])->assertForbidden();
        $this->switchTo($owner);
        $this->postJson($path.'/stage',['stage'=>'active'])->assertOk();
        $this->getJson($path)->assertJsonPath('status','in_progress')->assertJsonPath('workflow_stage','active');
        $this->switchTo($member);
        $submission = ['stage'=>'submitted','note'=>'Katalog foto siap diperiksa.','evidence_url'=>'https://example.test/hasil'];
        $this->postJson($path.'/stage',$submission)->assertOk();
        $this->switchTo($owner);
        $this->postJson($path.'/stage',['stage'=>'revision_requested','note'=>'Perbarui keterangan foto terakhir.'])->assertOk();
        $this->postJson($path.'/complete')->assertConflict();
        $this->switchTo($member);
        $this->postJson($path.'/stage',$submission)->assertOk();
        $this->switchTo($owner);
        $this->postJson($path.'/complete')->assertOk()->assertJsonPath('records_created',2);
        $this->postJson($path.'/stage',['stage'=>'archived'])->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('workflow_stage','archived');
        $this->switchTo($member);
        $this->getJson('/api/portfolio')->assertJsonPath('data.0.visibility','private')
            ->assertJsonPath('data.0.project_role','contributor')->assertJsonPath('data.0.confirmed_by',$owner->id)
            ->assertJsonPath('data.0.evidence_url',$submission['evidence_url']);
        $this->postJson($path.'/comments',['body'=>'Komentar sesudah arsip'])->assertConflict();
    }

    public function test_connection_and_public_link_portfolio_audiences_are_revocable(): void
    {
        $owner = $this->student('Nisa');
        $viewer = $this->student('Damar');
        $this->switchTo($owner);
        $record = $this->postJson('/api/portfolio',[
            'title'=>'Buku panduan','description'=>'Menyusun materi praktikum untuk tim riset.',
            'skills'=>['Menulis'],'visibility'=>'connections','evidence_url'=>'https://example.test/internal',
        ])->assertCreated()->json('public_id');
        $correction = ['target_type'=>'portfolio','target_id'=>$record,'reason'=>'correction','details'=>'Periksa kembali deskripsi kontribusi.'];
        $this->postJson('/api/reports',$correction)->assertCreated();
        $this->switchTo($viewer);
        $this->postJson('/api/reports',$correction)->assertNotFound();
        $this->getJson('/api/people/'.$owner->id)->assertJsonCount(0,'portfolio');
        $this->postJson('/api/people/'.$owner->id.'/connect')->assertCreated();
        $this->switchTo($owner);
        $connection = $this->getJson('/api/connections')->json('0.id');
        $this->postJson('/api/connections/'.$connection.'/accept')->assertOk();
        $this->switchTo($viewer);
        $this->getJson('/api/people/'.$owner->id)->assertJsonPath('portfolio.0.public_id',$record);
        $this->switchTo($owner);
        $share = $this->patchJson('/api/portfolio/'.$record,['visibility'=>'link'])->assertOk()
            ->assertJsonMissingPath('share_secret')->assertJsonMissingPath('share_digest')->json('share_path');
        [$url,$token] = explode('#',$share,2);
        $this->assertSame('/karya/'.$record,$url);
        $this->assertSame(64,strlen($token));
        $this->postJson('/logout')->assertOk();
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $endpoint = '/api/public/portfolio/'.$record;
        $headers = ['Origin'=>config('app.url'),'Referer'=>config('app.url').$url];
        $this->get($url)->assertOk()->assertDontSee($token);
        $this->postJson($endpoint,['token'=>$token],$headers)->assertOk()->assertExactJson([
            'title'=>'Buku panduan','description'=>'Menyusun materi praktikum untuk tim riset.',
            'skills'=>['Menulis'],'verification_status'=>'unverified',
        ]);
        $this->postJson($endpoint,['token'=>str_repeat('a',64)],$headers)->assertNotFound();
        $this->switchTo($owner);
        $rotated = $this->patchJson('/api/portfolio/'.$record,['visibility'=>'link','rotate'=>true])->assertOk()->json('share_path');
        $newToken = explode('#',$rotated,2)[1];
        $this->postJson($endpoint,['token'=>$token])->assertNotFound();
        $this->postJson($endpoint,['token'=>$newToken])->assertOk();
        $this->patchJson('/api/portfolio/'.$record,['visibility'=>'private'])->assertOk()->assertJsonMissingPath('share_path');
        $this->postJson($endpoint,['token'=>$newToken])->assertNotFound();
        $this->switchTo($viewer);
        $this->getJson('/api/people/'.$owner->id)->assertJsonCount(0,'portfolio');
    }
}
