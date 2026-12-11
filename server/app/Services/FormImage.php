<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Called inside the parent form's transaction, so metadata and its image are published together. */
final class FormImage
{
    public function __construct(private RasterImage $images) {}

    public function unpack(Request $request): void
    {
        if (!$request->has('payload')) return;
        $request->validate(['payload' => 'required|string|json|max:65536']);
        $payload = json_decode($request->input('payload'), true);
        if (!str_starts_with(ltrim($request->input('payload')), '{') || !is_array($payload)) {
            throw ValidationException::withMessages(['payload' => 'Isi formulir harus berupa objek JSON.']);
        }
        $request->merge($payload);
    }

    private function changes(Request $request): array
    {
        $data = $request->validate([
            'image_action' => 'sometimes|required|in:keep,remove,library,upload',
            'image_alt_text' => 'sometimes|nullable|string|max:250',
            'media_id' => 'required_if:image_action,library|prohibited_unless:image_action,library|uuid',
            'image' => 'required_if:image_action,upload|prohibited_unless:image_action,upload|file|max:4096',
        ]);
        $action = $data['image_action'] ?? 'keep';
        if ($action === 'keep') return array_intersect_key($data, ['image_alt_text' => true]);
        if ($action === 'remove') return ['image_version' => null, 'jpeg' => null, 'image_alt_text' => null];

        if ($action === 'library') {
            $asset = DB::table('campus_media')->where('tenant_id', $request->user()->current_tenant_id)
                ->where('public_id', $data['media_id'])->sharedLock()
                ->selectRaw("encode(jpeg,'hex') AS hex, alt_text")->firstOrFail();
            $hex = $asset->hex;
            $alt = array_key_exists('image_alt_text', $data) ? $data['image_alt_text'] : $asset->alt_text;
        } else {
            $hex = bin2hex($this->images->content($request->file('image')));
            $alt = $data['image_alt_text'] ?? null;
        }
        return ['jpeg' => '\\x'.$hex, 'image_version' => (string) Str::uuid(), 'image_alt_text' => $alt];
    }

    public function content(Request $request, string $id): void
    {
        $changes = $this->changes($request);
        if (!$changes) return;
        $row = DB::table('cms_content')->where('tenant_id', $request->user()->current_tenant_id)->where('public_id',$id);
        if (!array_key_exists('jpeg', $changes)) $row->whereNotNull('image_version');
        $row->update($changes + ['updated_at' => now()]);
    }

    public function cover(Request $request, array $parent): void
    {
        $changes = $this->changes($request);
        if (!$changes) return;
        $keys = ['tenant_id' => $request->user()->current_tenant_id] + $parent;
        $rows = DB::table('campus_feature_covers')->where($keys);
        if (!array_key_exists('jpeg', $changes)) {
            $rows->update($changes);
        } elseif ($changes['jpeg'] === null) {
            $rows->delete();
        } else {
            $rows->updateOrInsert($keys, $changes);
        }
    }
}
