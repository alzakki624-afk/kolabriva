<?php

namespace Tests\Feature;

use App\Notifications\AccountClosureCode;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\RegistersPilotAccounts;
use Tests\TestCase;

class AdminMediaMembershipTest extends TestCase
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

    public function test_private_gallery_copies_a_versioned_image_and_alt_text_into_published_content(): void
    {
        $pilot = config('app.tenant_slug');
        $this->getJson('/api/admin/media')->assertUnauthorized();
        $operator = $this->student('Editor');
        $this->role($operator, 'moderator');
        $this->getJson('/api/admin/media')->assertForbidden();
        $this->role($operator, 'site_admin');
        $headers = ['Accept' => 'application/json'];
        $this->post('/api/admin/media', ['title' => 'Ruang studio', 'image' => UploadedFile::fake()->createWithContent('ruang.png','invalid')], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $asset = $this->post('/api/admin/media', ['title' => 'Ruang studio', 'alt_text' => 'Meja panjang di studio',
            'image' => UploadedFile::fake()->image('ruang.png', 2000, 1000)], $headers)
            ->assertCreated()->assertJsonPath('width', 1600)->assertJsonPath('height', 800)->json();
        $id = $asset['public_id'];
        $this->assertGreaterThan(0, $asset['size_bytes']);
        $url = "/api/admin/media/$id";
        $this->getJson('/api/admin/media?q=studio')->assertOk()->assertJsonPath('data.0.public_id', $id)->assertJsonPath('last_page', 1);
        $this->getJson($url)->assertOk()->assertJsonMissingPath('jpeg');
        $original = $this->get($asset['image_url'])->assertOk()->assertHeader('Content-Type', 'image/jpeg')->getContent();
        $block = $this->postJson('/api/admin/content', ['kind'=>'section', 'slot'=>'cerita-studio', 'title'=>'Studio', 'status'=>'published'])
            ->assertCreated()->json('public_id');
        $this->putJson("/api/admin/content/$block/image", ['media_id'=>$id])->assertOk()->assertJsonPath('image_alt_text','Meja panjang di studio');
        $public = $this->getJson('/api/public/content')->assertOk()->json('data.0.image_url');
        $this->assertSame($original, $this->get($public)->assertOk()->getContent());
        $this->patchJson($url, ['title'=>'Judul baru', 'alt_text'=>'Gambar di galeri diperbarui'])->assertOk();
        parse_str(parse_url($asset['image_url'], PHP_URL_QUERY), $originalQuery);
        $replacement = $this->post($url.'/image', ['expected_version'=>$originalQuery['v'],
            'image'=>UploadedFile::fake()->image('lain.jpg', 80, 120)], $headers)
            ->assertOk()->assertJsonPath('height', 120)->json('image_url');
        $this->post($url.'/image', ['expected_version'=>$originalQuery['v'],
            'image'=>UploadedFile::fake()->image('potongan.jpg', 60, 60)], $headers)->assertConflict();
        $this->getJson($url)->assertOk()->assertJsonPath('image_url',$replacement);
        $this->get($asset['image_url'])->assertNotFound();
        $this->get($replacement)->assertOk();
        $this->getJson('/api/public/content')->assertOk()->assertJsonPath('data.0.image_alt_text','Meja panjang di studio');

        config(['app.tenant_slug'=>'galeri-kedua']);
        $this->seed(DatabaseSeeder::class);
        $other = $this->student('EditorDua');
        $this->role($other, 'site_admin');
        $otherBlock = $this->postJson('/api/admin/content', ['kind'=>'section', 'slot'=>'galeri', 'title'=>'Kampus dua'])->assertCreated()->json('public_id');
        $this->getJson('/api/admin/media')->assertOk()->assertJsonCount(0, 'data');
        $this->get($replacement)->assertNotFound();
        $this->putJson("/api/admin/content/$otherBlock/image", ['media_id'=>$id])->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
        $this->switchTo($operator);
        config(['app.tenant_slug'=>$pilot]);
        $this->deleteJson($url)->assertNoContent();
        $this->get($replacement)->assertNotFound();
        $this->assertSame($original, $this->get($public)->assertOk()->getContent());
        $this->getJson('/api/admin/dashboard')->assertOk()->assertJsonPath('audit.0.event','media.deleted');
    }

    public function test_removal_physically_withdraws_membership_without_destroying_project_evidence(): void
    {
        $manager = $this->student('Pengelola');
        $this->role($manager, 'site_admin');
        $member = $this->student('Asisten');
        $this->role($member, 'moderator');
        $project = $this->postJson('/api/projects', [
            'title'=>'Penulisan berita jurusan', 'summary'=>'Buat berita jurusan bersama tim kampus.',
            'description'=>'Kumpulkan wawancara dan foto kegiatan kampus untuk ditayangkan dalam buletin.',
            'category'=>'event','project_type'=>'organization','compensation_type'=>'unpaid','location_mode'=>'remote',
            'skills'=>['Menulis'],'member_limit'=>3,'deadline'=>now()->addWeek()->toDateString(),
        ])->assertCreated()->json('public_id');
        $photo = $this->post('/api/profile/avatar', ['avatar'=>UploadedFile::fake()->image('asisten.png')], ['Accept'=>'application/json'])
            ->assertOk()->json('avatar_url');
        $this->switchTo($manager);
        $route = "/api/admin/memberships/{$member->id}";
        $this->deleteJson("/api/admin/memberships/{$manager->id}")->assertForbidden();
        $this->get($photo)->assertOk();
        $this->deleteJson($route)->assertNoContent();
        DB::transaction(function () use ($member) {
            app(\App\Services\TenantContext::class)->setIdentity($member);
            $this->assertFalse(DB::table('tenant_memberships')->where('tenant_id',$member->current_tenant_id)
                ->where('user_id',$member->id)->exists());
        });
        $this->deleteJson($route)->assertConflict();
        $this->getJson('/api/admin/resources/users?q=Asisten')->assertJsonCount(0, 'data');
        $this->getJson('/api/admin/memberships/removed?q=Asisten')->assertOk()->assertJsonPath('data.0.previous_status','active');
        $this->getJson('/api/people?q=Asisten')->assertOk()->assertJsonCount(0);
        $this->get($photo)->assertNotFound();
        $this->getJson("/api/projects/$project")->assertOk()->assertJsonPath('owner_id',$member->id);
        $this->switchTo($member);
        $this->getJson('/api/user')->assertForbidden();
        $this->switchTo($manager);
        $this->postJson($route.'/restore')->assertOk()->assertJsonPath('role','moderator');
        $this->postJson($route.'/restore')->assertConflict();
        $this->get($photo)->assertOk();
        $this->switchTo($member);
        $this->getJson('/api/user')->assertOk()->assertJsonPath('can_moderate',true);
        $this->switchTo($manager);
        $this->patchJson("/api/admin/resources/users/{$member->id}", ['status'=>'suspended'])->assertOk();
        $this->deleteJson($route)->assertNoContent();
        config(['app.tenant_slug'=>'anggota-kampus-dua']);
        $this->seed(DatabaseSeeder::class);
        $other = $this->student('Pengurus');
        $this->role($other,'site_admin');
        $this->getJson('/api/admin/memberships/removed')->assertJsonCount(0, 'data');
        $this->deleteJson($route)->assertNotFound();
        $this->postJson($route.'/restore')->assertNotFound();
        $this->switchTo($manager);
        $this->postJson($route.'/restore')->assertOk()->assertJsonPath('status','suspended');
        $this->switchTo($member);
        $this->getJson('/api/user')->assertForbidden();
    }

    public function test_cms_form_publishes_the_image_and_metadata_together(): void
    {
        $manager = $this->student('Ratih');
        $this->role($manager, 'site_admin');
        $headers = ['Accept' => 'application/json'];
        $upload = ['image_action' => 'upload', 'image_alt_text' => 'Studio kayu'];
        $this->post('/api/admin/content', [
            'payload' => json_encode($upload + ['kind'=>'section','slot'=>'studio','title'=>'Batal','status'=>'published']),
            'image' => UploadedFile::fake()->createWithContent('rusak.png','invalid'),
        ], $headers)->assertUnprocessable();
        $this->getJson('/api/admin/content')->assertJsonCount(0,'data');
        $block = $this->post('/api/admin/content', [
            'payload' => json_encode($upload + ['kind'=>'section','slot'=>'studio','title'=>'Studio','status'=>'published']),
            'image' => UploadedFile::fake()->image('studio.png',60,32),
        ], $headers)->assertCreated()->assertJsonPath('image_alt_text','Studio kayu')->json();
        $blockUrl = '/api/admin/content/'.$block['public_id'];
        $public = $this->getJson('/api/public/content')->assertOk()->json('data.0.image_url');
        $original = $this->get($public)->assertOk()->assertHeader('Content-Type','image/jpeg')->getContent();
        $this->post($blockUrl, ['_method'=>'PATCH','payload'=>json_encode($upload + ['title'=>'Batal']),
            'image'=>UploadedFile::fake()->createWithContent('rusak.png','invalid')], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->getJson($blockUrl)->assertOk()->assertJsonPath('title','Studio')->assertJsonPath('image_url',$block['image_url']);
        $this->assertSame($original,$this->get($public)->assertOk()->getContent());
        $this->patchJson($blockUrl,['kind'=>'navigation','href'=>'/app'])->assertOk()->assertJsonPath('image_url',null);
        $this->get($public)->assertNotFound();
        $this->post($blockUrl.'/image',['image'=>UploadedFile::fake()->image('nav.png')],$headers)->assertUnprocessable();
    }

    public function test_custom_and_native_feature_covers_follow_the_parent_form_and_campus_visibility(): void
    {
        $manager = $this->student('Ratih');
        $this->role($manager, 'site_admin');
        $member = $this->student('Wira');
        $this->switchTo($manager);
        $headers = ['Accept' => 'application/json'];
        $upload = ['image_action' => 'upload', 'image_alt_text' => 'Studio kayu'];
        $library = $this->post('/api/admin/media', ['title'=>'Kolaborasi','alt_text'=>'Dua peserta berdiskusi',
            'image'=>UploadedFile::fake()->image('diskusi.jpg',72,38)],$headers)->assertCreated()->json();
        $copy = ['image_action'=>'library','media_id'=>$library['public_id']];
        $definition = ['slug'=>'studio-seni','title'=>'Studio seni','status'=>'published',
            'fields'=>[['key'=>'usul','type'=>'text','label'=>'Usul','required'=>false]]];
        $feature = $this->postJson('/api/admin/features',$definition + $copy)->assertCreated()
            ->assertJsonPath('image_alt_text','Dua peserta berdiskusi')->json();
        $featureUrl = '/api/admin/features/'.$feature['public_id'];
        $moduleUrl = '/api/admin/modules/ai';
        $module = $this->patchJson($moduleUrl,$copy + ['image_alt_text'=>'Foto modul'])->assertOk()->json();
        $this->deleteJson('/api/admin/media/'.$library['public_id'])->assertNoContent();
        $this->patchJson($featureUrl,$copy + ['title'=>'Jangan terbit'])->assertNotFound();
        $this->getJson($featureUrl)->assertJsonPath('title','Studio seni')->assertJsonPath('image_url',$feature['image_url']);
        $this->patchJson($moduleUrl,$copy + ['state'=>'hidden'])->assertNotFound();
        $this->getJson($moduleUrl)->assertJsonPath('state','active')->assertJsonPath('image_url',$module['image_url']);
        $this->switchTo($member);
        $published = $this->getJson('/api/features/studio-seni')->assertOk()->assertJsonPath('image_alt_text','Dua peserta berdiskusi')->json('image_url');
        $native = collect($this->getJson('/api/modules')->assertOk()->json('data'))->firstWhere('key','ai');
        $this->getJson('/api/features')->assertJsonPath('data.0.image_url', $published);
        $this->get('/app')->assertViewHas('workspaceModules',fn ($rows) => collect($rows)->firstWhere('key','ai') === $native);
        $this->assertSame($this->get($published)->assertOk()->getContent(), $this->get($native['image_url'])->assertOk()->getContent());
        $this->getJson($feature['image_url'])->assertForbidden();
        $this->switchTo($manager);
        $this->patchJson('/api/admin/modules/features',['state'=>'hidden'])->assertOk();
        $this->patchJson($moduleUrl,['state'=>'hidden'])->assertOk();
        $this->switchTo($member);
        $this->get($native['image_url'])->assertNotFound();
        $this->get($published)->assertNotFound();

        $this->switchTo($manager);
        $this->patchJson('/api/admin/modules/features',['state'=>'active'])->assertOk();
        $this->patchJson($featureUrl,['status'=>'hidden'])->assertOk();
        $this->get($feature['image_url'])->assertOk();
        $this->switchTo($member);
        $this->get($published)->assertNotFound();
        config(['app.tenant_slug'=>'lain-gambar-fitur']);
        $this->seed(DatabaseSeeder::class);
        $another = $this->student('Ratri');
        $this->role($another,'site_admin');
        $this->get($feature['image_url'])->assertNotFound();
        $this->get($module['image_url'])->assertNotFound();
        $this->switchTo($manager);
        $updated = $this->post($featureUrl, ['_method'=>'PATCH',
            'payload'=>json_encode($upload + ['title'=>'Studio baru']),
            'image'=>UploadedFile::fake()->image('baru.png',31,47)], $headers)
            ->assertOk()->assertJsonPath('title','Studio baru')->json('image_url');
        $this->get($feature['image_url'])->assertNotFound();
        $this->get($updated)->assertOk();
        $this->patchJson($featureUrl,['image_action'=>'keep','image_alt_text'=>'Kelas melukis'])
            ->assertOk()->assertJsonPath('image_url',$updated)->assertJsonPath('image_alt_text','Kelas melukis');
        $this->patchJson($featureUrl,['image_action'=>'remove'])->assertOk()->assertJsonPath('image_url',null);
        $this->get($updated)->assertNotFound();
        $this->patchJson($moduleUrl,['image_action'=>'remove'])->assertOk()->assertJsonPath('image_url',null);
        $this->get($module['image_url'])->assertNotFound();
    }

    public function test_anonymization_clears_personal_data_for_a_former_member(): void
    {
        $manager = $this->student('Administrator');
        $this->role($manager,'site_admin');
        $member = $this->student('Mahasiswa');
        $this->switchTo($manager);
        $route = "/api/admin/memberships/{$member->id}";
        $this->deleteJson($route)->assertNoContent();
        $this->switchTo($member);
        $this->post('/account/closure/challenge')->assertRedirect('/account/closure');
        $this->withCookie(config('session.cookie'), session()->getId());
        $code = Notification::sent($member, AccountClosureCode::class)->last()->code;
        $this->post('/account/closure/confirm',['code'=>$code,'confirm_closure'=>true])->assertRedirect('/account/closure/received');
        $this->artisan('kolabriva:account-closure',['reference'=>session('closure_receipt'),'--operator'=>'qa','--note'=>'Kasus uji','--action'=>'anonymize'])
            ->assertSuccessful();
        $this->switchTo($manager);
        $this->getJson('/api/admin/memberships/removed')->assertOk()->assertJsonCount(0,'data');
        $this->postJson($route.'/restore')->assertConflict();
        $db = DB::connection('pgsql_migrator');
        $db->transaction(function () use ($member, $db) {
            $db->selectOne("SELECT set_config('app.tenant_id',?,true),set_config('app.user_id',?,true)",
                [(string) $member->current_tenant_id,(string) $member->id]);
            $keys = ['tenant_id'=>$member->current_tenant_id, 'user_id'=>$member->id];
            $db->table('tenant_memberships')->insert($keys + ['role'=>'student','status'=>'active']);
            $this->assertFalse($db->table('user_profiles')->where($keys)->exists());
        });
    }
}
