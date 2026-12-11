<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomFeature;
use App\Services\AuditTrail;
use App\Services\FeatureSchema;
use App\Services\FormImage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class FeatureController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:100']);
        $query = CustomFeature::with('cover')->where('tenant_id',$request->user()->current_tenant_id)
            ->when($request->filled('q'), fn ($q) => $q->where('title','ilike','%'.$request->query('q').'%'))
            ->orderBy('position')->orderBy('public_id');
        if (!$request->routeIs('admin.api.*')) return ['data' => $query->where('status','published')->get()->map(fn ($item) => $item->card(false))];
        return $query->paginate(20)->through(fn ($item) => $item->card(true));
    }

    public function show(Request $request, string $feature)
    {
        return $this->find($request, $feature)->card($request->routeIs('admin.api.*'));
    }

    private function find(Request $request, string $key): CustomFeature
    {
        $query = CustomFeature::where('tenant_id', $request->user()->current_tenant_id);
        return $request->routeIs('admin.api.*') ? $query->findOrFail($key)
            : $query->where('status','published')->where('slug',$key)->firstOrFail();
    }

    public function save(Request $request, FormImage $images, ?string $feature = null)
    {
        $images->unpack($request);
        return DB::transaction(fn () => $this->saveDefinition($request, $images, $feature));
    }

    private function saveDefinition(Request $request, FormImage $images, ?string $feature)
    {
        $creating = $feature === null;
        $required = $creating ? 'required' : 'sometimes|required';
        $data = $request->validate([
            'slug' => [$creating ? 'required' : 'sometimes','required','string','max:72','regex:/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D'],
            'title' => "$required|string|max:160", 'description' => 'nullable|string|max:4000',
            'fields' => 'sometimes|array|list|max:16', 'position' => 'sometimes|integer|between:0,999',
            'status' => 'sometimes|in:draft,published,hidden',
        ]);
        if (isset($data['fields'])) $data['fields'] = FeatureSchema::fields($data['fields']);
        $item = $creating ? new CustomFeature(['position' => 0, 'status' => 'draft','fields' => []]) : $this->find($request,$feature);
        if ($creating) {
            $item->public_id = (string) Str::uuid();
            $item->tenant_id = $request->user()->current_tenant_id;
        } else {
            $item->lockDefinition();
            $item = $this->find($request,$feature);
            if (isset($data['fields']) && !FeatureSchema::compatible($item->fields,$data['fields'])) {
                abort_if(DB::table('feature_records')->where('feature_id',$item->getKey())->exists(), 409,
                    'Entri yang tersimpan masih memakai struktur kolom ini.');
            }
        }
        $item->fill($data);
        if ($item->status === 'published' && !$item->fields) {
            throw ValidationException::withMessages(['fields' => 'Tambahkan sedikitnya satu kolom sebelum menerbitkan fitur.']);
        }
        try {
            $item->save();
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Alamat fitur sudah digunakan di kampus ini.');
        }
        $images->cover($request, ['feature_id' => $item->getKey()]);
        AuditTrail::record($request->user(), $creating ? 'feature.created' : 'feature.updated', $item->getKey());
        return response()->json($item->card(true), $creating ? 201 : 200);
    }

    public function destroy(Request $request, string $feature)
    {
        $item = $this->find($request,$feature);
        $item->lockDefinition();
        abort_if(DB::table('feature_records')->where('feature_id',$feature)->exists(), 409,
            'Sembunyikan fitur atau hapus entri yang tersimpan terlebih dahulu.');
        $item->delete();
        AuditTrail::record($request->user(),'feature.deleted',$feature);
        return response()->noContent();
    }
}
