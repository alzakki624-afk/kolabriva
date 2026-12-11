<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class CoverImageController extends Controller
{
    public function __invoke(Request $request, string $version)
    {
        $tenant = $request->user()->current_tenant_id;
        $row = DB::table('campus_feature_covers')->where('tenant_id', $tenant)->where('image_version', $version);
        if (!$request->routeIs('admin.cover.image')) {
            $modules = DB::table('campus_modules')->where('tenant_id', $tenant);
            $published = DB::table('custom_features')->select('public_id')->where('tenant_id',$tenant)->where('status','published');
            $row->where(fn ($q) => $q->whereIn('module_key', (clone $modules)->select('module_key')->where('state','active'))
                ->orWhere(fn ($q) => $q->whereIn('feature_id', $published)
                    ->whereNotExists($modules->selectRaw('1')->where('module_key','features')->where('state','!=','active'))));
        }
        $image = $row->selectRaw("encode(jpeg,'base64') AS bytes")->firstOrFail();
        return response(base64_decode($image->bytes,true), 200, ['Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Cross-Origin-Resource-Policy' => 'same-origin']);
    }
}
