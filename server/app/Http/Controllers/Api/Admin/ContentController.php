<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentBlock;
use App\Services\AuditTrail;
use App\Services\FormImage;
use App\Services\RasterImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ContentController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:100']);
        return ContentBlock::cards()->where('tenant_id', $request->user()->current_tenant_id)
            ->when($request->filled('q'), fn ($query) => $query->where('title','ilike','%'.$request->query('q').'%'))
            ->orderBy('position')->orderBy('public_id')->paginate(20)->through(fn ($item) => $item->card());
    }

    private function block(Request $request, string $publicId, bool $lock = false): ContentBlock
    {
        return ContentBlock::cards()->where('tenant_id', $request->user()->current_tenant_id)
            ->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($publicId);
    }

    public function show(Request $request, string $publicId)
    {
        return $this->block($request, $publicId)->card();
    }

    public function save(Request $request, FormImage $images, ?string $publicId = null)
    {
        $images->unpack($request);
        return DB::transaction(fn () => $this->saveBlock($request, $images, $publicId));
    }

    private function saveBlock(Request $request, FormImage $images, ?string $publicId)
    {
        $creating = $publicId === null;
        $required = $creating ? 'required' : 'sometimes|required';
        $data = $request->validate([
            'kind' => "$required|in:hero,section,navigation",
            'slot' => [$required === 'required' ? 'required' : 'sometimes','required','string','max:72','regex:/^[a-z][a-z0-9-]*$/D'],
            'title' => "$required|string|max:160", 'body' => 'nullable|string|max:8000',
            'label' => 'nullable|string|max:80', 'href' => ['nullable','string','max:500','regex:~^/(?!/)[a-zA-Z0-9/_?=.%:#&+-]*$~D'],
            'position' => 'sometimes|integer|between:0,999', 'status' => 'sometimes|in:draft,published,hidden',
        ]);
        $item = $creating ? new ContentBlock(['position' => 0, 'status' => 'draft']) : $this->block($request,$publicId,true);
        if ($creating) {
            $item->public_id = (string) Str::uuid();
            $item->tenant_id = $request->user()->current_tenant_id;
        }
        $item->fill($data);
        if ($item->kind === 'navigation' && !$item->href) {
            throw \Illuminate\Validation\ValidationException::withMessages(['href' => 'Masukkan tujuan navigasi di situs ini.']);
        }
        $item->save();
        if ($item->kind === 'navigation') {
            if ($request->hasFile('image') || $request->filled('media_id') || in_array($request->input('image_action'), ['upload','library'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['image' => 'Tautan navigasi tidak menggunakan gambar.']);
            }
            $request->merge(['image_action' => 'remove']);
        }
        $images->content($request, $item->getKey());
        AuditTrail::record($request->user(), $creating ? 'cms.created' : 'cms.updated', $item->getKey());
        return response()->json($this->show($request, $item->getKey()), $creating ? 201 : 200);
    }

    public function destroy(Request $request, string $publicId)
    {
        $this->block($request, $publicId)->delete();
        AuditTrail::record($request->user(), 'cms.deleted', $publicId);
        return response()->noContent();
    }

    public function upload(Request $request, string $publicId, RasterImage $images)
    {
        $this->acceptsImage($request,$publicId);
        $request->validate(['image' => 'required|file|max:4096']);
        $jpeg = $images->content($request->file('image'));
        DB::update("UPDATE cms_content SET jpeg=decode(?,'base64'), image_alt_text=NULL, image_version=?, updated_at=now() WHERE public_id=? AND tenant_id=?",
            [base64_encode($jpeg), (string) Str::uuid(), $publicId, $request->user()->current_tenant_id]);
        AuditTrail::record($request->user(), 'cms.image.replaced', $publicId);
        return $this->show($request, $publicId);
    }

    public function removeImage(Request $request, string $publicId)
    {
        $item = $this->block($request,$publicId);
        $item->forceFill(['jpeg' => null, 'image_version' => null, 'image_alt_text' => null])->save();
        AuditTrail::record($request->user(), 'cms.image.removed', $publicId);
        return $item->card();
    }

    public function attachMedia(Request $request, string $publicId): array
    {
        $this->acceptsImage($request,$publicId);
        $data = $request->validate(['media_id' => 'required|uuid']);
        $tenant = $request->user()->current_tenant_id;
        $changed = DB::update("UPDATE cms_content AS c SET jpeg=m.jpeg, image_alt_text=m.alt_text,
            image_version=?, updated_at=now() FROM campus_media AS m
            WHERE c.tenant_id=? AND m.tenant_id=c.tenant_id AND c.public_id=? AND m.public_id=?",
            [(string) Str::uuid(), $tenant, $publicId, $data['media_id']]);
        abort_unless($changed, 404);
        AuditTrail::record($request->user(), 'cms.image.copied', $publicId);
        return $this->show($request, $publicId);
    }

    private function acceptsImage(Request $request, string $publicId): void
    {
        if ($this->block($request, $publicId, true)->kind === 'navigation') {
            throw \Illuminate\Validation\ValidationException::withMessages(['image' => 'Tautan navigasi tidak menggunakan gambar.']);
        }
    }

    public function image(Request $request, string $publicId)
    {
        return $this->renderImage($request, $request->user()->current_tenant_id, $publicId);
    }

    public function published(Request $request, ?string $publicId = null)
    {
        return DB::transaction(function () use ($request, $publicId) {
            $tenant = DB::table('tenants')->where('slug', config('app.tenant_slug'))->where('status','active')->value('id');
            if (!$tenant && !$publicId) return ['data' => []];
            abort_unless($tenant,404);
            DB::selectOne("SELECT set_config('app.public_cms_tenant', ?, true)", [(string) $tenant]);
            if ($publicId) return $this->renderImage($request, $tenant, $publicId, 'public');
            return ['data' => ContentBlock::cards()->where('tenant_id',$tenant)->where('status','published')
                ->where('slot','not like','workspace-%')->orderBy('position')->orderBy('public_id')->get()
                ->map(fn ($item) => $item->card('public'))];
        });
    }

    public function campus(Request $request, ?string $publicId = null)
    {
        $tenant = $request->user()->current_tenant_id;
        if ($publicId) return $this->renderImage($request, $tenant, $publicId, 'campus');
        return ['data' => ContentBlock::cards()->where('tenant_id',$tenant)->where('status','published')
            ->where('kind','section')->where('slot','like','workspace-%')->orderBy('position')->orderBy('public_id')
            ->get()->map(fn ($item) => $item->card('campus'))];
    }

    private function renderImage(Request $request, int $tenant, string $publicId, string $scope = 'admin')
    {
        $row = DB::table('cms_content')->where('public_id',$publicId)->where('tenant_id',$tenant)->whereNotNull('image_version')->where('kind','!=','navigation')
            ->when($scope !== 'admin', fn ($q) => $q->where('status','published'))
            ->when($scope === 'campus', fn ($q) => $q->where('kind','section')->where('slot','like','workspace-%'))
            ->when($scope === 'public', fn ($q) => $q->where('slot','not like','workspace-%'))
            ->selectRaw("encode(jpeg,'base64') AS bytes, image_version")->first();
        abort_unless($row && (!$request->has('v') || $request->query('v') === $row->image_version), 404);
        return response(base64_decode($row->bytes, true), 200, ['Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff','Cross-Origin-Resource-Policy' => 'same-origin']);
    }
}
