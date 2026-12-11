<?php

namespace App\Http\Controllers\Api;

use App\Domain\Admin\CampusModules;
use App\Http\Controllers\Controller;
use App\Models\PortfolioRecord;
use App\Models\Project;
use App\Models\UserConnection;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CampusModules $modules)
    {
        $request->validate(['days' => ['sometimes', 'integer', 'in:7,14,30']]);
        $user = $request->user();
        $off = $modules->rows($user)->where('state','!=','active')->pluck('module_key')->flip();
        $operator = $off->isNotEmpty() && $user->canAdminister();
        $showProjects = !$off->has('projects') || $operator;
        $showPortfolio = !$off->has('portfolio') || $operator;
        $showPeople = !$off->has('people') || $operator;
        $days = $request->integer('days', 7);
        $today = CarbonImmutable::today(config('app.timezone'));
        $start = $today->subDays($days - 1);
        $projects = Project::where('tenant_id', $user->current_tenant_id)
            ->where(fn ($q) => $q->where('owner_id', $user->id)
                ->orWhereHas('members', fn ($members) => $members->where('user_id', $user->id)));
        $counts = $showProjects ? (clone $projects)->selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status') : collect();
        $records = $showPortfolio ? PortfolioRecord::where('user_id', $user->id)->selectRaw('verification_status, count(*) as count')
            ->groupBy('verification_status')->pluck('count', 'verification_status') : collect();
        $connections = $showPeople ? UserConnection::where('status', 'accepted')
            ->where(fn ($q) => $q->where('requester_id', $user->id)->orWhere('addressee_id', $user->id))->count() : 0;

        $activityQuery = DB::table('project_tasks')->select('created_at')->where('created_by', $user->id)
            ->where('created_at', '>=', $start->toIso8601String())
            ->unionAll(DB::table('project_comments')->select('created_at')->where('user_id', $user->id)
                ->where('created_at', '>=', $start->toIso8601String()));
        $dailyCounts = $showProjects ? DB::query()->fromSub($activityQuery, 'activity')
            ->selectRaw('date(created_at at time zone ?) as day, count(*) as count', [config('app.timezone')])
            ->groupBy('day')->pluck('count', 'day') : collect();
        $activity = [];
        for ($date = $start; $date <= $today; $date = $date->addDay()) {
            $day = $date->toDateString();
            $activity[] = ['date' => $day, 'count' => (int) ($dailyCounts[$day] ?? 0)];
        }

        return response()->json([
            'totals' => [
                'active_projects' => (int) ($counts['open'] ?? 0) + (int) ($counts['in_progress'] ?? 0),
                'completed_projects' => (int) ($counts['completed'] ?? 0), 'connections' => $connections,
                'portfolio' => (int) $records->sum(), 'verified' => (int) ($records['verified'] ?? 0),
            ],
            'activity' => $activity,
            'pending_applications' => $showProjects ? DB::table('project_applications as a')->join('projects as p','p.id','=','a.project_id')
                ->where('p.owner_id', $user->id)->where('a.status','pending')->count() : 0,
            'upcoming_tasks' => $showProjects ? DB::table('project_tasks as t')->join('projects as p','p.id','=','t.project_id')
                ->where('t.assigned_to', $user->id)->where('t.status','!=','done')->orderBy('t.due_at')->limit(5)
                ->get(['t.title','t.due_at','p.public_id as project_public_id']) : [],
            'upcoming' => $showProjects ? $projects->whereIn('status', ['open', 'in_progress'])
                ->where('deadline', '>=', now()->toIso8601String())->orderBy('deadline')
                ->limit(5)->get(['public_id', 'title', 'deadline']) : [],
        ]);
    }
}
