<?php

namespace App\Http\Controllers;

use App\Domain\Admin\CampusModules;
use App\Models\Project;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function __construct(private TenantContext $context, private CampusModules $modules) {}

    public function feature(Request $request, string $slug): View
    {
        return $this->render($request, 'features', true);
    }

    public function __invoke(Request $request, ?string $section = null): View
    {
        return $this->render($request, $section);
    }

    private function render(Request $request, ?string $section, bool $featureDetail = false): View
    {
        $user = $request->user();
        return $this->context->run($user, function () use ($request, $user, $section, $featureDetail) {
            $catalog = $this->modules->catalog($user);
            $admin = $user->canAdminister();
            $projectDetail = $section === 'workspace' || $request->filled('project');
            if (!$admin) {
                if ($projectDetail) abort_unless($catalog['projects']['enabled'] || $catalog['explore']['enabled'], 404);
                if (isset($catalog[$section])) abort_unless($catalog[$section]['enabled'], 404);
            }
            $isDashboard = $section === null && !$projectDetail;
            $dashboardProjects = [];
            if ($isDashboard && ($admin || $catalog['explore']['enabled'])) {
                $dashboardProjects = Project::directoryFor($user)
                    ->select(['public_id', 'title', 'category', 'deadline'])
                    ->addSelect(['owner_name' => User::select('name')->whereColumn('users.id', 'projects.owner_id')])
                    ->withCount('members')->latest()->orderBy('id')->limit(4)->get()
                    ->map(fn (Project $project) => [
                        'public_id' => $project->public_id, 'title' => $project->title,
                        'category' => $project->category, 'owner' => ['name' => $project->owner_name],
                        'deadline' => $project->deadline?->toISOString(), 'members_count' => (int) $project->members_count,
                    ])->all();
            }

            $viewData = ['workspaceModules' => array_values($catalog), 'workspaceIsAdmin' => $admin];
            if ($isDashboard) $viewData['dashboardProjects'] = $dashboardProjects;
            if ($featureDetail) $viewData['featureDetail'] = true;

            return view('app', $viewData);
        });
    }
}
