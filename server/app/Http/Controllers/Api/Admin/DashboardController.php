<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class DashboardController extends Controller
{
    public function __invoke(Request $request): array
    {
        $tenant = $request->user()->current_tenant_id;
        $totals = [];
        foreach (['users' => 'tenant_memberships','projects' => 'projects','content' => 'cms_content',
                     'features' => 'custom_features','reports' => 'user_reports'] as $name => $table) {
            $totals[$name] = DB::table($table)->where('tenant_id',$tenant)->count();
        }
        return ['totals' => $totals,'audit' => DB::table('audit_logs')->where('tenant_id',$tenant)
            ->latest('id')->limit(15)->get(['event','subject','created_at'])];
    }
}
