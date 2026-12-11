<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\RegistersPilotAccounts;
use Tests\TestCase;

class ProfileMediaTest extends TestCase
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

    private function photo(string $format, int $width = 83, int $height = 52): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 80, 110, 140));
        ob_start();
        match ($format) {
            'jpeg' => imagejpeg($image),
            'webp' => imagewebp($image),
            'png' => imagepng($image),
        };
        $source = ob_get_clean();
        if ($format === 'jpeg') {
            $comment = 'Metadata from the original photo';
            $source = substr($source, 0, 2)."\xff\xfe".pack('n', strlen($comment) + 2).$comment.substr($source, 2);
        }
        return UploadedFile::fake()->createWithContent('photo.'.$format, $source);
    }

    private function upload(UploadedFile $photo)
    {
        return $this->post('/api/profile/avatar', ['avatar' => $photo], ['Accept' => 'application/json']);
    }

    public function test_members_can_initialize_an_absent_profile_from_either_editor(): void
    {
        $migrator = DB::connection('pgsql_migrator');
        $tenant = DB::table('tenants')->where('slug', config('app.tenant_slug'))->value('id');

        foreach (['student', 'moderator', 'campus_admin', 'site_admin'] as $index => $role) {
            $member = User::forceCreate(['name' => 'Nama Awal', 'email' => $role.'@example.test',
                'email_verified_at' => now(), 'current_tenant_id' => $tenant]);
            $migrator->transaction(function () use ($migrator, $tenant, $member, $role) {
                $migrator->selectOne("SELECT set_config('app.tenant_id', ?, true), set_config('app.user_id', ?, true)",
                    [(string) $tenant, (string) $member->id]);
                $keys = ['tenant_id' => $tenant, 'user_id' => $member->id];
                $migrator->table('tenant_memberships')->insert($keys + ['status' => 'active', 'role' => $role === 'site_admin' ? $role : 'student']);
                if (in_array($role, ['moderator', 'campus_admin'], true)) {
                    $migrator->table('tenant_memberships')->where($keys)->update(['role' => $role]);
                }
                $this->assertFalse($migrator->table('user_profiles')->where($keys)->exists());
            });
            $this->switchTo($member);
            $photoFirst = $index % 2 === 1;
            $url = $photoFirst ? $this->upload($this->photo('webp'))->assertOk()->json('avatar_url') : null;
            $this->patchJson('/api/profile', ['name' => 'Nama Diperbarui', 'faculty' => 'Sains'])
                ->assertOk()->assertJsonPath('visibility', 'tenant')->assertJsonPath('avatar_url', $url);
            if (!$photoFirst) $url = $this->upload($this->photo('png'))->assertOk()->json('avatar_url');
            $this->getJson('/api/user')->assertOk()->assertJsonPath('name', 'Nama Diperbarui')
                ->assertJsonPath('faculty', 'Sains')->assertJsonPath('avatar_url', $url)
                ->assertJsonPath('can_administer', $role === 'site_admin');
            $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        }
        $this->patchJson('/api/profile', ['availability' => ['hours_per_week' => 5, 'work_modes' => ['hybrid']]])->assertOk();
        $this->patchJson('/api/profile', ['name' => 'Pengelola kampus', 'availability' => ['hours_per_week' => 8]])
            ->assertOk()->assertJsonPath('availability.hours_per_week', 8)->assertJsonPath('availability.work_modes.0', 'hybrid');
    }

    public function test_photo_is_reencoded_versioned_and_protected_on_every_read(): void
    {
        $owner = $this->student('Maya');
        $viewer = $this->student('Dina');
        $this->switchTo($owner);
        $url = $this->upload($this->photo('jpeg'))->assertOk()->json('avatar_url');
        $this->getJson('/api/user')->assertOk()->assertJsonPath('avatar_url', $url);
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('Metadata from the original photo', $response->getContent());
        $this->assertSame([384, 384, IMAGETYPE_JPEG], array_slice(getimagesizefromstring($response->getContent()), 0, 3));
        $this->postJson("/api/people/{$viewer->id}/connect")->assertCreated();
        $this->switchTo($viewer);
        $this->get($url)->assertOk();
        $this->getJson("/api/people/{$owner->id}")->assertOk()->assertJsonPath('avatar_url', $url);
        $this->getJson('/api/connections')->assertOk()->assertJsonPath('0.requester.avatar_url', $url);
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('0.actor_avatar_url', $url);

        $this->switchTo($owner);
        $this->patchJson('/api/profile', ['visibility' => 'private'])->assertOk();
        $this->get($url)->assertOk();
        $this->switchTo($viewer);
        $this->get($url)->assertNotFound();
        $this->getJson('/api/notifications')->assertJsonPath('0.actor_avatar_url', null);
        $this->switchTo($owner);
        $this->patchJson('/api/profile', ['visibility' => 'tenant'])->assertOk();
        $this->postJson("/api/people/{$viewer->id}/block")->assertNoContent();
        $this->switchTo($viewer);
        $this->get($url)->assertNotFound();
        $this->switchTo($owner);
        $replacement = $this->upload($this->photo('webp'))->assertOk()->json('avatar_url');
        $this->assertNotSame($url, $replacement);
        $this->get($url)->assertNotFound();
        $this->get($replacement)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->deleteJson('/api/profile/avatar')->assertOk()->assertJsonPath('avatar_url', null);
        $this->get($replacement)->assertNotFound();
        $this->getJson('/api/user')->assertJsonPath('avatar_url', null);
        $this->postJson('/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson($replacement)->assertUnauthorized();
    }

    public function test_invalid_photos_preserve_the_previous_photo(): void
    {
        $this->student('Gita');
        $url = $this->upload($this->photo('png'))->assertOk()->json('avatar_url');
        $this->upload(UploadedFile::fake()->createWithContent('picture.jpg', 'ordinary text'))->assertUnprocessable()->assertJsonValidationErrors('avatar');
        $this->upload(UploadedFile::fake()->createWithContent('vector.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'))->assertUnprocessable();
        $this->upload($this->photo('png', 6001, 1))->assertUnprocessable()->assertJsonValidationErrors('avatar');
        $this->upload(UploadedFile::fake()->create('photo.png', 4097, 'image/png'))->assertUnprocessable();
        $this->getJson('/api/user')->assertOk()->assertJsonPath('avatar_url', $url);
        $this->get($url)->assertOk();
    }

    public function test_tone_and_volume_round_trip_and_survive_older_clients(): void
    {
        $this->student('Wulan');
        $settings = ['theme' => 'light', 'strength' => 86, 'transparency' => 60, 'blur' => 18,
            'brightness' => 100, 'saturation' => 140, 'reducedMotion' => false, 'sound' => true];
        $this->putJson('/api/preferences', $settings)->assertOk()
            ->assertJsonPath('preferences.notification_tone', 'crystal')->assertJsonPath('preferences.notification_volume', 45);
        $this->putJson('/api/preferences', $settings + ['notification_tone' => 'pulse', 'notification_volume' => 0])->assertOk();
        $this->putJson('/api/preferences', $settings)->assertOk();
        $this->getJson('/api/preferences')->assertOk()
            ->assertJsonPath('preferences.notification_tone', 'pulse')->assertJsonPath('preferences.notification_volume', 0);
        $this->putJson('/api/preferences', $settings + ['notification_tone' => 'unlisted', 'notification_volume' => 101])
            ->assertUnprocessable()->assertJsonValidationErrors(['notification_tone', 'notification_volume']);
    }
}
