<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomFeature;
use App\Services\AuditTrail;
use App\Services\FeatureSchema;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class FeatureRecordController extends Controller
{
    private function feature(Request $request, string $key, bool $write = false): CustomFeature
    {
        $admin = $request->routeIs('admin.api.*');
        $query = CustomFeature::where('tenant_id',$request->user()->current_tenant_id)
            ->where($admin ? 'public_id' : 'slug',$key)->when(!$admin, fn ($q) => $q->where('status','published'));
        $feature = $query->firstOrFail();
        if (!$write) return $feature;
        $feature->lockDefinition(editingSchema: false);
        return $query->firstOrFail();
    }

    private function entries(Request $request, CustomFeature $feature): Builder
    {
        return DB::table('feature_records')->where('tenant_id',$request->user()->current_tenant_id)
            ->where('feature_id',$feature->getKey())
            ->when(!$request->routeIs('admin.api.*'), fn ($q) => $q->where('user_id',$request->user()->id))
            ->select(['public_id','values','created_at','updated_at','user_id']);
    }

    private function entry(object $row, bool $admin): array
    {
        $result = ['public_id' => $row->public_id,'values' => json_decode($row->values, false, 512, JSON_THROW_ON_ERROR),
            'created_at' => $row->created_at, 'updated_at' => $row->updated_at];
        if ($admin) $result['user_id'] = $row->user_id;
        return $result;
    }

    public function index(Request $request, string $feature)
    {
        return $this->entries($request, $this->feature($request, $feature))->latest('created_at')->orderBy('public_id')
            ->paginate(20)->through(fn ($row) => $this->entry($row,$request->routeIs('admin.api.*')));
    }

    public function save(Request $request, string $feature, ?string $recordId = null)
    {
        $request->validate(['values' => 'present|array|max:16']);
        $definition = $this->feature($request,$feature,true);
        $query = $this->entries($request,$definition);
        $existing = $recordId ? (clone $query)->where('public_id',$recordId)->lockForUpdate()->firstOrFail() : null;
        $before = $existing ? json_decode($existing->values, true, 512, JSON_THROW_ON_ERROR) : [];
        $values = FeatureSchema::values($definition->fields,array_replace($before,$request->input('values')));
        $data = ['values' => json_encode((object) $values, JSON_THROW_ON_ERROR),'updated_at' => now()];
        $id = $recordId ?? (string) Str::uuid();
        if ($existing) {
            (clone $query)->where('public_id',$id)->update($data);
        } else {
            DB::table('feature_records')->insert($data + ['public_id' => $id,'feature_id' => $definition->getKey(),
                'tenant_id' => $request->user()->current_tenant_id,'user_id' => $request->user()->id]);
        }
        AuditTrail::record($request->user(), $existing ? 'feature.record.updated' : 'feature.record.created', $id);
        return response()->json($this->entry($query->where('public_id',$id)->firstOrFail(),$request->routeIs('admin.api.*')), $existing ? 200 : 201);
    }

    public function destroy(Request $request, string $feature, string $recordId)
    {
        $deleted = $this->entries($request, $this->feature($request,$feature,true))->where('public_id',$recordId)->delete();
        abort_unless($deleted,404);
        AuditTrail::record($request->user(),'feature.record.deleted',$recordId);
        return response()->noContent();
    }
}
