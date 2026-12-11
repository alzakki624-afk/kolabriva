<?php

namespace App\Http\Controllers\Api\Admin;

use App\Domain\Admin\CampusModules;
use App\Http\Controllers\Controller;
use App\Services\AuditTrail;
use App\Services\FormImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ModuleController extends Controller
{
    public function index(Request $request, CampusModules $modules)
    {
        return ['data' => array_values($modules->catalog($request->user(), $request->routeIs('admin.api.*')))];
    }

    public function show(Request $request, CampusModules $modules, string $module)
    {
        $modules->defaults($module);
        return $modules->catalog($request->user(), true)[$module];
    }

    public function save(Request $request, CampusModules $modules, FormImage $images, string $module)
    {
        $images->unpack($request);
        return DB::transaction(fn () => $this->saveModule($request,$modules,$images,$module));
    }

    private function saveModule(Request $request, CampusModules $modules, FormImage $images, string $module)
    {
        $defaults = $modules->defaults($module);
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:72',
            'description' => 'sometimes|nullable|string|max:350',
            'position' => 'sometimes|required|integer|between:0,999',
            'state' => 'sometimes|required|in:active,hidden',
        ]);
        if (array_key_exists('description', $data)) $data['description'] ??= '';
        $user = $request->user();
        $rows = $modules->rows($user)->where('module_key',$module);
        // Materialize a default row on the first change. The unique key serializes first-time writes.
        $rows->insertOrIgnore(['tenant_id' => $user->current_tenant_id, 'module_key' => $module] + $defaults);
        $prior = $rows->lockForUpdate()->first();
        if ($request->isMethod('delete')) {
            if ($prior->state !== 'removed') {
                $rows->update(['state'=>'removed']);
                AuditTrail::record($user, 'module.removed', $module);
            }
            return response()->noContent();
        }
        if ($request->isMethod('post')) {
            abort_unless($prior->state === 'removed', 409, 'Modul sudah terpasang.');
            $data['state'] = 'active';
        } else {
            abort_if($prior->state === 'removed', 409, 'Tambahkan kembali modul sebelum menyuntingnya.');
        }
        if ($data) $rows->update($data);
        $images->cover($request, ['module_key' => $module]);
        AuditTrail::record($user, $request->isMethod('post') ? 'module.added' : 'module.updated', $module);
        return response()->json($modules->catalog($user,true)[$module], $request->isMethod('post') ? 201 : 200);
    }
}
