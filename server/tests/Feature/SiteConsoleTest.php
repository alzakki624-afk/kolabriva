<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AccountClosureCode;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\Concerns\RegistersPilotAccounts;
use Tests\TestCase;

class SiteConsoleTest extends TestCase
{
    use DatabaseMigrations, RegistersPilotAccounts;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'pgsql', 'app.tenant_invite_code' => 'TemporaryPilotInvite32']);
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
    }

    protected function tearDown(): void
    {
        config(['database.default' => 'pgsql_migrator']);
        parent::tearDown();
    }

    public function test_native_modules_control_member_pages_api_and_shares_within_each_campus(): void
    {
        $operator = $this->student('Pengatur');
        $this->role($operator,'site_admin');
        $member = $this->student('Pengisi');
        $admin = '/api/admin/modules';
        $this->getJson('/api/modules')->assertOk()->assertJsonCount(7,'data');
        $this->patchJson("$admin/ai",['state'=>'hidden'])->assertForbidden();
        $this->switchTo($operator);
        $this->patchJson("$admin/ai",['title'=>'Studio ide', 'position'=>1])->assertOk()->assertJsonPath('title','Studio ide');
        $this->patchJson("$admin/ai",['position'=>1000])->assertUnprocessable();
        $this->deleteJson("$admin/settings")->assertNotFound();
        $this->deleteJson("$admin/ai")->assertNoContent();
        $this->getJson("$admin/ai")->assertOk()->assertJsonPath('state','removed');
        $this->patchJson("$admin/ai",['state'=>'active'])->assertConflict();
        $this->get('/app/ai')->assertOk();
        $this->getJson('/api/ai/conversations')->assertOk();
        $this->switchTo($member);
        $this->get('/app/ai')->assertNotFound();
        $this->postJson('/api/ai/chat',[])->assertNotFound();
        $this->get('/app/settings')->assertOk();
        $work = $this->postJson('/api/portfolio',['title'=>'Laporan riset','description'=>'Catatan kegiatan penelitian lingkungan.',
            'skills'=>['Riset'],'visibility'=>'link'])->assertCreated()->json();
        [$publicPath,$token] = explode('#',$work['share_path']);
        $endpoint = '/api/public/portfolio/'.$work['public_id'];
        $headers = ['Origin'=>config('app.url'),'Referer'=>config('app.url').$publicPath];
        $this->postJson($endpoint,['token'=>$token],$headers)->assertOk();
        $this->switchTo($operator);
        $this->patchJson("$admin/portfolio",['state'=>'hidden'])->assertOk();
        $this->postJson($endpoint,['token'=>$token],$headers)->assertNotFound();
        $this->postJson("$admin/ai")->assertCreated()->assertJsonPath('title','Studio ide')->assertJsonPath('enabled',true);
        $this->postJson("$admin/ai")->assertConflict();
        $this->deleteJson("$admin/features")->assertNoContent();
        $this->switchTo($member);
        $this->getJson('/api/portfolio')->assertNotFound();
        $this->getJson('/api/features')->assertNotFound();
        $this->get('/app/features/jurnal')->assertNotFound();
        $this->getJson('/api/ai/conversations')->assertOk();
        config(['app.tenant_slug'=>'kampus-modul-kedua']);
        $this->seed(DatabaseSeeder::class);
        $this->student('Lainkampus');
        $this->getJson('/api/modules')->assertOk()->assertJsonPath('data.0.title','Studio AI');
        $this->getJson('/api/portfolio')->assertOk();
        $this->getJson('/api/features')->assertOk();
    }

    public function test_cms_publication_image_and_admin_membership_are_scoped_to_the_tenant(): void
    {
        $pilot = config('app.tenant_slug');
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
        $operator = $this->student('Operator');
        $this->getJson('/api/user')->assertJsonPath('can_administer',false);
        $this->getJson('/api/admin/dashboard')->assertForbidden();
        $this->role($operator,'moderator');
        $this->getJson('/api/admin/dashboard')->assertForbidden();
        $this->role($operator,'site_admin');
        $this->getJson('/api/user')->assertJsonPath('can_administer',true);

        $id = $this->postJson('/api/admin/content',['kind'=>'hero','slot'=>'hero','title'=>'Satu kampus','body'=>'Proyek kreatif mahasiswa.'])
            ->assertCreated()->assertJsonPath('status','draft')->json('public_id');
        $url = "/api/admin/content/$id";
        $this->getJson('/api/public/content')->assertExactJson(['data'=>[]]);
        $this->patchJson($url,['href'=>'https://external.example/'])->assertUnprocessable();
        $this->post($url.'/image',['image'=>UploadedFile::fake()->createWithContent('file.webp','Bukan gambar')],['Accept'=>'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $img = $this->post($url.'/image',['image'=>UploadedFile::fake()->image('kampus.png',320,180)],['Accept'=>'application/json'])
            ->assertOk()->json('image_url');
        $bytes = $this->get($img)->assertOk()->assertHeader('Content-Type','image/jpeg')->getContent();
        $this->assertSame([320,180,IMAGETYPE_JPEG],array_slice(getimagesizefromstring($bytes),0,3));
        $this->get("/api/public/content/$id/image")->assertNotFound();
        $this->patchJson($url,['status'=>'published','href'=>'/app'])->assertOk();
        $public = $this->getJson('/api/public/content')->assertOk()->assertJsonPath('data.0.title','Satu kampus')->json('data.0.image_url');
        $this->get($public)->assertOk()->assertHeader('Content-Type','image/jpeg');
        $this->getJson('/api/admin/dashboard')->assertOk()->assertJsonPath('totals.content',1)->assertJsonPath('audit.0.event','cms.updated');

        config(['app.tenant_slug'=>'kampus-dua']);
        $this->seed(DatabaseSeeder::class);
        $other = $this->student('Beda');
        $this->role($other,'site_admin');
        $this->getJson('/api/admin/content')->assertOk()->assertJsonCount(0,'data');
        $this->patchJson($url,['title'=>'Tidak boleh'])->assertNotFound();
        $this->getJson('/api/public/content')->assertExactJson(['data'=>[]]);
        $this->get($public)->assertNotFound();
        $this->switchTo($operator);
        config(['app.tenant_slug'=>$pilot]);
        $this->patchJson($url,['status'=>'hidden'])->assertOk();
        $this->get($public)->assertNotFound();
        $this->deleteJson($url.'/image')->assertOk()->assertJsonPath('image_url',null);
        $this->get($img)->assertNotFound();
        $this->deleteJson($url)->assertNoContent();
        $this->getJson($url)->assertNotFound();
    }

    public function test_workspace_publication_and_image_follow_the_members_actual_campus(): void
    {
        $original = config('app.tenant_slug');
        $this->getJson('/api/campus/content')->assertUnauthorized();
        $first = $this->student('KampusPertama');
        $this->role($first,'site_admin');
        $firstId = $this->postJson('/api/admin/content',['kind'=>'section','slot'=>'workspace-focus',
            'title'=>'Ruang kampus pertama','status'=>'published'])->assertCreated()->json('public_id');
        $this->post("/api/admin/content/$firstId/image",['image'=>UploadedFile::fake()->image('ruang.png',140,80)],
            ['Accept'=>'application/json'])->assertOk();
        $peer = $this->student('MahasiswaKampus');
        $image = $this->getJson('/api/campus/content')->assertOk()->assertJsonPath('data.0.public_id',$firstId)->json('data.0.image_url');
        $this->get($image)->assertOk()->assertHeader('Content-Type','image/jpeg');
        $this->getJson('/api/public/content')->assertExactJson(['data'=>[]]);
        $this->get("/api/public/content/$firstId/image")->assertNotFound();
        config(['app.tenant_slug'=>'institusi-kedua']);
        $this->seed(DatabaseSeeder::class);
        $second = $this->student('KampusKedua');
        $this->role($second,'site_admin');
        $secondId = $this->postJson('/api/admin/content',['kind'=>'section','slot'=>'workspace-focus',
            'title'=>'Ruang kampus kedua','status'=>'published'])->assertCreated()->json('public_id');
        config(['app.tenant_slug'=>$original]);
        $this->getJson('/api/campus/content')->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.public_id',$secondId);
        $this->get($image)->assertNotFound();
        $this->switchTo($first);
        $this->patchJson("/api/admin/content/$firstId",['status'=>'hidden'])->assertOk();
        $this->switchTo($peer);
        $this->getJson('/api/campus/content')->assertOk()->assertJsonCount(0,'data');
        $this->get($image)->assertNotFound();
    }

    public function test_dynamic_forms_validate_values_preserve_records_and_hide_data_between_members(): void
    {
        $admin = $this->student('Pengelola');
        $this->role($admin,'site_admin');
        $student = $this->student('Aditya');
        $peer = $this->student('Rekan');
        $this->switchTo($admin);
        $field = ['key'=>'agenda','label'=>'Agenda riset','type'=>'text','required'=>true];
        $choice = ['key'=>'sesi','label'=>'Sesi','type'=>'select','required'=>false,'options'=>['Pagi','Sore']];
        $endpoint = '/api/admin/features';
        $this->postJson($endpoint,['slug'=>'alamat--rusak','title'=>'Contoh'])->assertUnprocessable()->assertJsonValidationErrors('slug');
        $id = $this->postJson($endpoint,['slug'=>'laporan-riset','title'=>'Laporan riset','fields'=>[$field,$choice]])
            ->assertCreated()->json('public_id');
        $this->postJson($endpoint,['slug'=>'laporan-riset','title'=>'Duplikat'])->assertConflict();
        $this->switchTo($student);
        $this->getJson('/api/features')->assertOk()->assertJsonCount(0,'data');
        $this->switchTo($admin);
        $this->patchJson("$endpoint/$id",['status'=>'published'])->assertOk();
        $this->switchTo($student);
        $feature = '/api/features/laporan-riset';
        $this->getJson('/api/features')->assertOk()->assertJsonPath('data.0.public_id',$id);
        $this->getJson($feature)->assertOk()->assertJsonPath('fields.0.label','Agenda riset');
        $this->postJson("$feature/records",['values'=>['sesi'=>'Siang']])->assertUnprocessable()->assertJsonValidationErrors(['values.agenda','values.sesi']);
        $this->postJson("$feature/records",['values'=>['tidak_ada'=>'Rahasia']])->assertUnprocessable();
        $record = $this->postJson("$feature/records",['values'=>['agenda'=>'Diskusi','sesi'=>'Pagi']])->assertCreated()->json('public_id');
        $this->patchJson("$feature/records/$record",['values'=>['sesi'=>'Sore']])->assertOk()->assertJsonPath('values.agenda','Diskusi');
        $this->switchTo($peer);
        $this->getJson("$feature/records")->assertOk()->assertJsonCount(0,'data');
        $this->deleteJson("$feature/records/$record")->assertNotFound();
        $this->switchTo($admin);
        $this->getJson("$feature/records")->assertOk()->assertJsonCount(0,'data');
        $this->getJson("$endpoint/$id/records")->assertOk()->assertJsonPath('data.0.user_id',$student->id);
        $this->patchJson("$endpoint/$id",['fields'=>[$field]])->assertConflict();
        $this->deleteJson("$endpoint/$id")->assertConflict();
        $this->patchJson("$endpoint/$id",['status'=>'hidden'])->assertOk();
        $this->switchTo($student);
        $this->getJson("$feature/records")->assertNotFound();
        $this->switchTo($admin);
        $this->deleteJson("$endpoint/$id/records/$record")->assertNoContent();
        $this->deleteJson("$endpoint/$id")->assertNoContent();
    }

    public function test_closure_removes_only_the_members_private_entries_even_in_a_hidden_feature(): void
    {
        $admin = $this->student('Perancang');
        $this->role($admin,'site_admin');
        $member = $this->student('Peserta');
        $this->switchTo($admin);
        $id = $this->postJson('/api/admin/features',['slug'=>'buku-catatan','title'=>'Buku catatan','status'=>'published',
            'fields'=>[['key'=>'catatan','label'=>'Catatan sendiri','type'=>'text','required'=>true]]])->assertCreated()->json('public_id');
        $this->postJson('/api/features/buku-catatan/records',['values'=>['catatan'=>'Catatan pengelola']])->assertCreated();
        $this->switchTo($member);
        $this->postJson('/api/features/buku-catatan/records',['values'=>['catatan'=>'Catatan peserta']])->assertCreated();
        $this->switchTo($admin);
        $this->patchJson("/api/admin/features/$id",['status'=>'hidden'])->assertOk();
        $this->switchTo($member);
        $this->post('/account/closure/challenge')->assertRedirect('/account/closure');
        $this->withCookie(config('session.cookie'), session()->getId());
        $code = Notification::sent($member, AccountClosureCode::class)->last()->code;
        $this->post('/account/closure/confirm',['code'=>$code,'confirm_closure'=>true])->assertRedirect('/account/closure/received');
        $options = ['reference'=>session('closure_receipt'),'--operator'=>'penguji','--note'=>'Keputusan sintetis'];
        $this->artisan('kolabriva:account-closure', $options + ['--action'=>'retain'])->assertSuccessful();
        $this->switchTo($admin);
        $rows = "/api/admin/features/$id/records";
        $this->getJson($rows)->assertOk()->assertJsonCount(2,'data');
        $this->artisan('kolabriva:account-closure',$options + ['--action'=>'anonymize'])->assertSuccessful();
        $this->getJson($rows)->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.user_id',$admin->id);
    }

    public function test_operational_editor_preserves_credentials_evidence_and_tenant_boundaries(): void
    {
        $admin = $this->student('Situs');
        $this->role($admin,'site_admin');
        $member = $this->student('Pelapor');
        $root = '/api/admin/resources';
        $this->getJson($root)->assertForbidden();
        $this->switchTo($admin);
        $this->getJson($root)->assertOk()->assertJsonCount(6,'data');
        $this->getJson("$root/sessions")->assertNotFound();
        $account = $this->postJson("$root/users",['name'=>'Penyunting baru','email'=>'baru@example.test',
            'password'=>'TemporaryCampus#2026','role'=>'student','status'=>'active'])->assertCreated()->json('id');
        $this->patchJson("$root/users/$account",['name'=>'Penyunting kelas','role'=>'moderator'])->assertOk();
        $this->getJson("$root/users?q=kelas")->assertOk()->assertJsonPath('data.0.role','moderator')
            ->assertJsonMissingPath('data.0.password')->assertJsonMissingPath('data.0.remember_token');
        $this->patchJson("$root/users/$account",['password'=>'OtherPassword#2026'])->assertUnprocessable();
        $this->patchJson("$root/users/$account",['role'=>'site_admin'])->assertUnprocessable();
        $this->deleteJson("$root/users/{$admin->id}")->assertForbidden();
        $this->deleteJson("$root/users/{$member->id}")->assertNoContent();
        $this->switchTo($member);
        $this->getJson('/api/user')->assertForbidden();
        $this->postJson('/logout')->assertOk();
        Auth::forgetGuards();
        $this->postJson('/login',['email'=>$member->email,'password'=>'PilotPassword#2026','remember'=>true])->assertForbidden();
        $this->assertGuest('web');
        $member->forceFill(['google_id'=>'suspended-campus-subject'])->save();
        $identity = (new GoogleUser())->setRaw(['email_verified'=>true])->map([
            'id'=>$member->google_id,'email'=>$member->email,'name'=>$member->name,
        ]);
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($identity);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
        $this->get('/auth/google/callback')->assertForbidden();
        $this->assertGuest('web');
        $this->switchTo($admin);
        $this->patchJson("$root/users/{$member->id}",['status'=>'active'])->assertOk();
        $this->switchTo($member);
        $this->getJson('/api/user')->assertOk();
        $report = $this->postJson('/api/reports',['target_type'=>'user','target_id'=>$admin->id,'reason'=>'other'])
            ->assertCreated()->json('public_id');
        $this->switchTo($admin);
        $this->getJson('/api/moderation/reports')->assertForbidden();
        $this->getJson("$root/reports")->assertOk()->assertJsonPath('data.0.id',$report);
        $this->patchJson("$root/reports/$report",['status'=>'resolved','note'=>'Laporan telah ditinjau.'])->assertOk();
        $this->patchJson("$root/reports/$report",['status'=>'reviewing','note'=>'Tinjau kembali.'])->assertConflict();
        $this->deleteJson("$root/reports/$report")->assertStatus(405);
        $this->switchTo($member);
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('0.type','report_review')
            ->assertJsonPath('0.data.report_id',$report);
        $this->switchTo($admin);
        $project = $this->postJson("$root/projects",['title'=>'Siaran berita kampus','summary'=>'Penerbitan berita kegiatan mahasiswa.',
            'description'=>'Susun agenda liputan dan dokumentasikan kegiatan mahasiswa setiap pekan.',
            'category'=>'event','skills'=>'Fotografi, Penulisan'])->assertCreated()->json('id');
        $publicId = $this->getJson('/api/projects/mine?tab=owned')->assertOk()->assertJsonPath('data.0.status','draft')->json('data.0.public_id');
        $this->patchJson("$root/projects/$project",['title'=>'Siaran berita mahasiswa'])->assertOk();
        $task = $this->postJson("$root/tasks",['project_id'=>$project,'title'=>'Buat jadwal','status'=>'todo'])->assertCreated()->json('id');
        $this->patchJson("$root/tasks/$task",['title'=>'Susun jadwal','status'=>'done'])->assertOk();
        $this->getJson("$root/tasks?q=Susun")->assertOk()->assertJsonPath('data.0.status','done');
        $comment = $this->postJson("$root/comments",['project_id'=>$project,'body'=>'Diskusi kegiatan mahasiswa'])->assertCreated()->json('id');
        $this->patchJson("$root/comments/$comment",['body'=>'Diskusi jadwal kegiatan'])->assertOk();
        $this->getJson("$root/comments?q=jadwal")->assertOk()->assertJsonPath('data.0.id',$comment);
        $work = $this->postJson("$root/portfolio",['user_id'=>$member->id,'title'=>'Galeri mahasiswa',
            'description'=>'Hasil dokumentasi kegiatan mahasiswa.'])->assertCreated()->json('id');
        $this->patchJson("$root/portfolio/$work",['title'=>'Galeri dokumentasi'])->assertOk();
        $this->getJson("$root/portfolio?q=dokumentasi")->assertOk()->assertJsonPath('data.0.id',$work);

        config(['app.tenant_slug'=>'institusi-lain']);
        $this->seed(DatabaseSeeder::class);
        $other = $this->student('Pengurus');
        $this->role($other,'site_admin');
        $this->patchJson("$root/users/$account",['name'=>'Tidak terlihat'])->assertNotFound();
        $this->patchJson("$root/projects/$project",['title'=>'Judul lain'])->assertNotFound();
        $this->postJson("$root/tasks",['project_id'=>$project,'title'=>'Tugas lain','status'=>'todo'])->assertUnprocessable();
        $this->getJson("$root/comments")->assertOk()->assertJsonCount(0,'data');
        $this->deleteJson("$root/portfolio/$work")->assertNotFound();
        $this->getJson("$root/reports")->assertOk()->assertJsonCount(0,'data');
        $this->switchTo($admin);
        $this->deleteJson("$root/portfolio/$work")->assertNoContent();
        $this->deleteJson("$root/comments/$comment")->assertNoContent();
        $this->deleteJson("$root/tasks/$task")->assertNoContent();
        $this->deleteJson("$root/projects/$project")->assertNoContent();
        $this->getJson("/api/projects/$publicId")->assertOk()->assertJsonPath('workflow_stage','archived');
        $this->deleteJson("$root/projects/$project")->assertNoContent();
        $live = $this->postJson('/api/projects',[
            'title'=>'Liputan untuk pekan kampus','summary'=>'Tim mahasiswa meliput berita kegiatan kampus.',
            'description'=>'Siapkan tim liputan dan jadwal dokumentasi kegiatan mahasiswa setiap pekan.',
            'category'=>'event','project_type'=>'organization','compensation_type'=>'unpaid','location_mode'=>'remote',
            'skills'=>['Fotografi'],'member_limit'=>3,'deadline'=>now()->addWeek()->toDateString(),
        ])->assertCreated();
        $liveId = $live->json('id');
        $this->deleteJson("$root/projects/$liveId")->assertConflict();
        $public = $live->json('public_id');
        $this->postJson("/api/projects/$public/stage",['stage'=>'cancelled','note'=>'Agenda sudah dibatalkan oleh pemilik.'])->assertOk();
        $this->deleteJson("$root/projects/$liveId")->assertNoContent();
        $this->getJson("/api/projects/$public")->assertOk()->assertJsonPath('workflow_stage','archived');
    }
}
