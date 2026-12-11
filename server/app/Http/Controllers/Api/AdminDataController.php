<?php

namespace App\Http\Controllers\Api;

use App\Domain\Admin\ResourceCatalog;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Project;
use App\Services\AdminAccounts;
use App\Services\AuditTrail;
use App\Services\ProjectInput;
use App\Services\ProjectWorkflow;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AdminDataController extends Controller
{
    public function __construct(private AdminAccounts $accounts) {}

    public function catalog()
    {
        return response()->json(['data' => array_values(ResourceCatalog::definitions())]);
    }

    public function index(Request $request, string $resource)
    {
        $request->validate(['q'=>'nullable|string|max:160','page'=>'sometimes|integer|min:1']);
        $definition = $this->resource($resource);
        $query = $this->query($request->user(), $resource);
        $searchColumn = match ($resource) {
            'users' => 'u.name', 'comments' => 'body', 'reports' => 'reason', default => 'title',
        };
        if ($request->filled('q')) {
            $term = '%'.str_replace(['\\','%','_'], ['\\\\','\\%','\\_'], trim($request->query('q'))).'%';
            $query->where(function ($query) use ($searchColumn, $term, $resource) {
                $query->where($searchColumn, 'ilike', $term);
                if ($resource === 'users') $query->orWhere('u.email','ilike',$term);
            });
        }
        if ($resource !== 'users') {
            $key = $resource === 'reports' ? 'public_id as id' : 'id';
            $query->select([$key, ...array_column($definition['fields'],'key')]);
        }
        $rows = $query->orderByDesc($resource === 'users' ? 'u.id' : 'created_at')
            ->orderBy($resource === 'reports' ? 'public_id' : ($resource === 'users' ? 'u.id' : 'id'))->paginate(20);
        if ($resource === 'projects') $rows->through(function ($row) {
            $row->skills = implode(', ', json_decode($row->skills,true,flags: JSON_THROW_ON_ERROR));
            return $row;
        });
        return $rows;
    }

    public function store(Request $request, string $resource)
    {
        $this->resource($resource, 'create');
        $actor = $request->user();
        if ($resource === 'users') {
            $id = $this->accounts->save($request);
        } else {
            $data = $this->values($request,$resource);
            $data += ['tenant_id'=>$actor->current_tenant_id,'created_at'=>now(),'updated_at'=>now()];
            $data += match ($resource) {
                'projects' => ['public_id'=>(string)Str::uuid(),'owner_id'=>$actor->id,'status'=>'draft'],
                'tasks' => ['created_by'=>$actor->id], 'comments' => ['user_id'=>$actor->id],
                'portfolio' => ['public_id'=>(string)Str::uuid(),'visibility'=>'private','verification_status'=>'unverified'],
            };
            $id = DB::table(ResourceCatalog::TABLES[$resource])->insertGetId($data);
            if ($resource === 'projects') {
                DB::table('project_members')->insert(['tenant_id'=>$actor->current_tenant_id,'project_id'=>$id,
                    'user_id'=>$actor->id,'role'=>'owner','member_status'=>'active','created_at'=>now(),'updated_at'=>now()]);
                ProjectWorkflow::record(Project::findOrFail($id),$actor,'draft');
            }
        }
        AuditTrail::record($actor,"admin.$resource.created",$id);
        return response()->json(['id'=>$id],201);
    }

    public function update(Request $request, string $resource, string $record)
    {
        $this->resource($resource, 'update');
        $actor = $request->user();
        if ($resource === 'users') {
            abort_unless(ctype_digit($record),404);
            $this->accounts->save($request,(int)$record);
        } else {
            $query = $this->record($actor,$resource,$record);
            if ($resource === 'reports') return app(ReportController::class)->review($request,$record);
            $row = $query->lockForUpdate()->firstOrFail();
            $query->update($this->values($request,$resource,$row) + ['updated_at'=>now()]);
        }
        AuditTrail::record($actor,"admin.$resource.updated",$record);
        return response()->json(['id'=>$record]);
    }

    public function destroy(Request $request, string $resource, string $record)
    {
        $this->resource($resource, 'delete');
        $actor = $request->user();
        if ($resource === 'users') {
            abort_unless(ctype_digit($record),404);
            $this->accounts->suspend($actor,(int)$record);
        } else {
            $query = $this->record($actor,$resource,$record);
            if ($resource === 'projects') {
                $project = Project::findOrFail($query->firstOrFail(['id'])->id)->lockForChanges();
                if (ProjectWorkflow::stage($project) === 'archived') return response()->noContent();
                abort_unless(in_array($project->status, ['draft','completed','cancelled'], true), 409,
                    'Selesaikan atau batalkan proyek yang sedang berjalan sebelum mengarsipkannya.');
                if ($project->status === 'draft') $project->update(['status'=>'archived']);
                ProjectWorkflow::record($project,$actor,'archived');
            } else {
                abort_unless($query->delete(), 404);
            }
        }
        AuditTrail::record($actor, match ($resource) {
            'users'=>'admin.users.suspended', 'projects'=>'admin.projects.archived', default=>"admin.$resource.deleted",
        },$record);
        return response()->noContent();
    }

    private function resource(string $key, ?string $action = null): array
    {
        $definition = ResourceCatalog::definitions()[$key] ?? null;
        abort_unless($definition,404);
        if ($action) abort_unless(in_array($action,$definition['actions'],true),405);
        return $definition;
    }

    private function query(User $actor, string $resource): Builder
    {
        return $resource === 'users' ? $this->accounts->query($actor)
            : DB::table(ResourceCatalog::TABLES[$resource])->where('tenant_id',$actor->current_tenant_id);
    }

    private function record(User $actor, string $key, string $id): Builder
    {
        abort_unless($key === 'reports' ? Str::isUuid($id) : ctype_digit($id) && strlen($id) <= 18,404);
        return $this->query($actor,$key)->where($key === 'reports' ? 'public_id' : 'id',$id);
    }

    private function values(Request $request, string $resource, ?object $existing = null): array
    {
        $rules = match ($resource) {
            'projects' => ['title'=>'required|string|min:8|max:180','summary'=>'required|string|min:20|max:500',
                'description'=>'required|string|min:40|max:10000','category'=>['required', Rule::in(array_keys(ProjectInput::CATEGORIES))],
                'skills'=>'required|string|max:500','deadline'=>'nullable|date_format:Y-m-d'],
            'tasks' => ['project_id'=>'required|integer|min:1','title'=>'required|string|max:180','details'=>'nullable|string|max:4000',
                'due_at'=>'nullable|date_format:Y-m-d','status'=>'required|in:todo,in_progress,review,blocked,done'],
            'comments' => ['project_id'=>'required|integer|min:1','body'=>'required|string|max:4000'],
            'portfolio' => ['user_id'=>'required|integer|min:1','title'=>'required|string|max:180',
                'description'=>'required|string|min:20|max:4000','evidence_url'=>'nullable|url:http,https|max:2048'],
        };
        if ($existing) {
            foreach ($rules as $field => $rule) $rules[$field] = is_array($rule) ? ['sometimes',...$rule] : 'sometimes|'.$rule;
        }
        $data = $request->validate($rules);
        foreach (['user_id','project_id'] as $key) {
            if (!isset($data[$key])) continue;
            if ($existing && (int) $existing->$key !== (int) $data[$key]) {
                throw ValidationException::withMessages([$key=>'Pemilik dan proyek asal terikat pada catatan ini.']);
            }
            $target = $key === 'project_id' ? $this->query($request->user(),'projects')->where('id',$data[$key])
                : $this->accounts->query($request->user())->where('u.id',$data[$key]);
            if (!$target->exists()) throw ValidationException::withMessages([$key=>'Pilihan tidak ditemukan pada kampus ini.']);
            if ($existing) unset($data[$key]);
        }
        if (isset($data['skills'])) {
            $skills = array_values(array_unique(array_filter(array_map('trim',explode(',',$data['skills'])))));
            validator(['skills'=>$skills],['skills'=>'required|array|min:1|max:12','skills.*'=>'string|min:2|max:40'])->validate();
            $data['skills'] = json_encode($skills,JSON_THROW_ON_ERROR);
        }
        return $data;
    }
}
