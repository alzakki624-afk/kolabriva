<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditTrail;
use App\Services\RasterImage;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class MediaController extends Controller
{
    private const FIELDS = ['public_id', 'title', 'alt_text', 'description', 'width', 'height',
        'size_bytes', 'image_version', 'created_at', 'updated_at'];

    private function media(Request $request): Builder
    {
        return DB::table('campus_media')->where('tenant_id', $request->user()->current_tenant_id);
    }

    private function card(object $item): array
    {
        $card = (array) $item;
        $card['image_url'] = "/api/admin/media/{$item->public_id}/image?v={$item->image_version}";
        unset($card['image_version']);
        return $card;
    }

    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:160', 'page' => 'sometimes|integer|min:1']);
        $query = $this->media($request);
        if ($request->filled('q')) {
            $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($request->query('q'))).'%';
            $query->where(fn ($fields) => $fields->where('title', 'ilike', $term)
                ->orWhere('alt_text', 'ilike', $term)->orWhere('description', 'ilike', $term));
        }
        return $query->orderByDesc('updated_at')->orderBy('public_id')->paginate(20, self::FIELDS)
            ->through(fn ($item) => $this->card($item));
    }

    public function show(Request $request, string $publicId): array
    {
        return $this->card($this->media($request)->where('public_id', $publicId)->firstOrFail(self::FIELDS));
    }

    private function metadata(Request $request, bool $creating): array
    {
        return $request->validate(['title' => $creating ? 'required|string|max:160' : 'sometimes|required|string|max:160',
            'alt_text' => 'nullable|string|max:250', 'description' => 'nullable|string|max:2000']);
    }

    public function store(Request $request, RasterImage $images)
    {
        $data = $this->metadata($request, true);
        $request->validate(['image' => 'required|file|max:4096']);
        $bytes = $images->content($request->file('image'));
        [$width, $height] = getimagesizefromstring($bytes);
        $id = (string) Str::uuid();
        DB::insert("INSERT INTO campus_media (tenant_id, public_id, image_version, title, alt_text, description, width, height, jpeg)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, decode(?, 'base64'))",
            [$request->user()->current_tenant_id, $id, (string) Str::uuid(), $data['title'], $data['alt_text'] ?? null,
                $data['description'] ?? null, $width, $height, base64_encode($bytes)]);
        AuditTrail::record($request->user(), 'media.created', $id);
        return response()->json($this->show($request, $id), 201);
    }

    public function update(Request $request, string $publicId): array
    {
        $data = $this->metadata($request, false);
        $changed = $this->media($request)->where('public_id', $publicId)->update($data + ['updated_at' => now()]);
        abort_unless($changed, 404);
        AuditTrail::record($request->user(), 'media.updated', $publicId);
        return $this->show($request, $publicId);
    }

    public function replace(Request $request, string $publicId, RasterImage $images): array
    {
        $asset = $this->media($request)->where('public_id', $publicId);
        abort_unless($asset->exists(), 404);
        $input = $request->validate(['image' => 'required|file|max:4096','expected_version' => 'sometimes|required|uuid']);
        $bytes = $images->content($request->file('image'));
        [$width, $height] = getimagesizefromstring($bytes);
        $bindings = [base64_encode($bytes), $width, $height, (string) Str::uuid(), $publicId, $request->user()->current_tenant_id];
        $compareVersion = '';
        if (isset($input['expected_version'])) {
            $compareVersion = ' AND image_version=?';
            $bindings[] = $input['expected_version'];
        }
        $changed = DB::update("UPDATE campus_media SET jpeg=decode(?,'base64'), width=?, height=?, image_version=?, updated_at=now()
            WHERE public_id=? AND tenant_id=?".$compareVersion, $bindings);
        if (!$changed) {
            abort_unless($asset->exists(),404);
            abort(409, 'Gambar sudah diganti. Buka kembali versi terbaru sebelum menyimpan.');
        }
        AuditTrail::record($request->user(), 'media.image.replaced', $publicId);
        return $this->show($request, $publicId);
    }

    public function image(Request $request, string $publicId)
    {
        $item = $this->media($request)->where('public_id', $publicId)
            ->selectRaw("image_version, encode(jpeg,'base64') AS bytes")->firstOrFail();
        abort_if($request->has('v') && $request->query('v') !== $item->image_version, 404);
        return response(base64_decode($item->bytes, true), 200, ['Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Cross-Origin-Resource-Policy' => 'same-origin']);
    }

    public function destroy(Request $request, string $publicId)
    {
        abort_unless($this->media($request)->where('public_id', $publicId)->delete(), 404);
        AuditTrail::record($request->user(), 'media.deleted', $publicId);
        return response()->noContent();
    }
}
