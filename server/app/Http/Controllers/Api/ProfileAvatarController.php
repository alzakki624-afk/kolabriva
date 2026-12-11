<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserProfile;
use App\Services\AuditTrail;
use App\Services\RasterImage;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ProfileAvatarController extends Controller
{
    public function store(Request $request, RasterImage $images, TenantContext $tenants): JsonResponse
    {
        $request->validate(['avatar' => ['required', 'file', 'max:4096']]);
        $jpeg = $images->avatar($request->file('avatar'));
        $actor = $request->user();

        return $tenants->run($actor, function () use ($actor, $jpeg) {
            $profile = UserProfile::lockForOwner($actor);
            $version = (string) Str::uuid();
            DB::statement(<<<'SQL'
                INSERT INTO profile_avatars (profile_id, public_id, jpeg) VALUES (?, ?, decode(?, 'base64'))
                ON CONFLICT (profile_id) DO UPDATE SET public_id = EXCLUDED.public_id, jpeg = EXCLUDED.jpeg
                SQL, [$profile->id, $version, base64_encode($jpeg)]);
            $url = route('profile.avatar.show', ['publicId' => $version], false);
            $profile->update(['avatar_url' => $url]);
            AuditTrail::record($actor, 'profile.avatar.replaced', $actor->id);

            return response()->json(['avatar_url' => $url]);
        });
    }

    public function destroy(Request $request): JsonResponse
    {
        $actor = $request->user();
        $profile = UserProfile::lockForOwner($actor);
        DB::table('profile_avatars')->where('profile_id', $profile->id)->delete();
        $profile->update(['avatar_url' => null]);
        AuditTrail::record($actor, 'profile.avatar.removed', $actor->id);

        return response()->json(['avatar_url' => null]);
    }

    public function show(string $publicId): Response
    {
        $row = DB::selectOne("SELECT encode(jpeg, 'base64') AS image FROM profile_avatars WHERE public_id = ?", [$publicId]);
        abort_unless($row, 404);

        return response(base64_decode($row->image, true), 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'inline; filename="avatar.jpg"',
            'Cross-Origin-Resource-Policy' => 'same-origin',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

}
