<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectComment;
use App\Models\PortfolioRecord;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        return DB::table('user_reports')->where('reporter_id', $request->user()->id)->latest()->paginate(20,
            ['public_id','target_type','target_id','reason','details','status','note','created_at']);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'target_type' => ['required', Rule::in(['project','comment','user','portfolio'])],
            'target_id' => ['required', in_array($request->input('target_type'), ['project','portfolio'],true) ? 'uuid' : 'integer'],
            'reason' => ['required', Rule::in($request->input('target_type') === 'portfolio' ? ['correction'] : ['spam','scam','harassment','privacy','other'])],
            'details' => ['required_if:target_type,portfolio','nullable','string','max:1500'],
        ]);
        $user = $request->user();
        $target = match ($data['target_type']) {
            'project' => Project::where('public_id', $data['target_id']),
            'comment' => ProjectComment::whereKey($data['target_id']),
            'portfolio' => PortfolioRecord::where('public_id',$data['target_id'])->where('user_id',$user->id),
            'user' => User::whereKey($data['target_id'])->where('current_tenant_id', $user->current_tenant_id)
                ->whereNotNull('email_verified_at')->whereHas('profile'),
        };
        abort_unless($target->exists(), 404);
        $id = (string) Str::uuid();
        DB::table('user_reports')->insert($data + [
            'public_id' => $id, 'reporter_id' => $user->id, 'tenant_id' => $user->current_tenant_id,
            'status' => 'received', 'created_at' => now(), 'updated_at' => now(),
        ]);
        AuditTrail::record($user, 'report.created', $id);
        return response()->json(['public_id' => $id, 'status' => 'received'], 201);
    }

    public function queue(Request $request)
    {
        abort_unless($request->user()->canModerate(), 403);
        return DB::table('user_reports')->where('tenant_id', $request->user()->current_tenant_id)->latest()->paginate(20);
    }

    public function review(Request $request, string $publicId)
    {
        $user = $request->user();
        $authorized = $request->routeIs('admin.api.data.update') ? $user->canAdminister() : $user->canModerate();
        abort_unless($authorized, 403);
        $data = $request->validate([
            'status' => ['required', Rule::in(['reviewing','resolved','dismissed'])],
            'note' => ['required','string','min:5','max:1000'],
        ]);
        $report = DB::table('user_reports')->where('public_id', $publicId)->first();
        abort_unless($report, 404);
        abort_if($report->reporter_id == $user->id, 403, 'Laporan ini memerlukan peninjau lain.');
        $changed = DB::table('user_reports')->where('public_id', $publicId)->whereIn('status', ['received','reviewing'])
            ->where('status', '!=', $data['status'])->update($data + ['updated_at' => now()]);
        abort_unless($changed, 409, 'Status laporan sudah berubah.');
        AuditTrail::record($user, 'report.'.$data['status'], $publicId);
        UserNotification::deliver([
            'tenant_id' => $user->current_tenant_id, 'user_id' => $report->reporter_id,
            'type' => 'report_review', 'title' => 'Ada kabar tentang laporanmu',
            'body' => $data['note'], 'data' => ['report_id' => $publicId],
        ]);
        return response()->json(['public_id' => $publicId, 'status' => $data['status']]);
    }
}
