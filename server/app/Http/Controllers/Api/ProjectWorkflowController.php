<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Services\ProjectInput;
use App\Services\ProjectWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProjectWorkflowController extends Controller
{
    public function draft(Request $request, ?string $publicId = null)
    {
        $rules = ProjectInput::rules();
        $rules['title'] = ['required','string','min:3','max:180'];
        $rules['description'] = ['nullable','string','max:10000'];
        $rules['summary'] = ['nullable','string','max:500'];
        $rules['skills'] = ['sometimes','array','max:12'];
        foreach (['category','project_type','compensation_type','location_mode','member_limit'] as $name) {
            array_unshift($rules[$name], 'sometimes');
        }
        $data = $request->validate($rules);
        foreach (['summary','description'] as $name) {
            if (array_key_exists($name, $data)) $data[$name] ??= '';
        }
        return DB::transaction(function () use ($publicId, $request, $data) {
            $user = $request->user();
            if ($publicId) {
                $project = Project::where('public_id', $publicId)->firstOrFail();
                $this->authorize('update', $project);
                $project->lockForChanges();
                abort_unless($project->status === 'draft', 409, 'Hanya draf yang masih dapat disunting.');
                $project->update($data);
            } else {
                $project = Project::create($data + [
                    'public_id'=>(string) Str::uuid(), 'tenant_id'=>$user->current_tenant_id, 'owner_id'=>$user->id,
                    'status'=>'draft', 'summary'=>'', 'description'=>'', 'category'=>'other','skills'=>[],
                ]);
                ProjectMember::create(['tenant_id'=>$project->tenant_id,'project_id'=>$project->id,'user_id'=>$user->id,'role'=>'owner','member_status'=>'active']);
                ProjectWorkflow::record($project, $user, 'draft');
            }
            return response()->json($project, $publicId ? 200 : 201);
        });
    }

    public function publish(Request $request, string $publicId)
    {
        $data = $request->validate(ProjectInput::rules());
        $project = Project::where('public_id',$publicId)->firstOrFail();
        $this->authorize('update', $project);
        $project->lockForChanges();
        abort_unless($project->status === 'draft',409,'Proyek telah diterbitkan.');
        $project->update($data + ['status'=>'open']);
        ProjectWorkflow::record($project,$request->user(),'published');
        return response()->json($project);
    }

    public function transition(Request $request, string $publicId)
    {
        $data = $request->validate([
            'stage'=>['required','in:reviewing,forming_team,active,submitted,revision_requested,cancelled,archived'],
            'note'=>['required_if:stage,submitted,revision_requested,cancelled','nullable','string','min:10','max:1500'],
            'evidence_url'=>['nullable','prohibited_unless:stage,submitted','url:https','max:2048'],
        ]);
        $user = $request->user();
        $project = Project::where('public_id',$publicId)->firstOrFail()->lockForChanges();
        $stage = ProjectWorkflow::stage($project);
        $next = $data['stage'];
        abort_unless($project->owner_id === $user->id || ($next === 'submitted' && $project->members()->where('user_id',$user->id)->exists()), 403);
        abort_unless(in_array($next,ProjectWorkflow::actions($project,$user,$stage),true),409,'Tahap proyek telah berubah. Muat ulang ruang proyek.');
        if ($next === 'active') $project->update(['status'=>'in_progress']);
        if ($next === 'cancelled') $project->update(['status'=>'cancelled']);
        ProjectWorkflow::record($project,$user,$next,$data['note'] ?? null,$data['evidence_url'] ?? null);
        return response()->json(['workflow_stage'=>$next]);
    }
}
