<?php

namespace App\Http\Controllers\Api;

use App\Domain\Admin\CampusModules;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectApplication;
use App\Models\ProjectMember;
use App\Models\ProjectTask;
use App\Models\PortfolioRecord;
use App\Models\UserNotification;
use App\Models\User;
use App\Services\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use App\Services\ProjectInput;
use App\Services\ProjectWorkflow;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'string', 'max:40'],
            'type' => ['nullable', 'string', 'max:24'], 'per_page' => ['nullable', 'integer', 'between:1,30'],
            'mode' => ['nullable','in:remote,hybrid,on_site'], 'status' => ['nullable','in:open,in_progress,completed'],
            'skill' => ['nullable','string','max:40'], 'deadline' => ['nullable','date_format:Y-m-d'],
            'sort' => ['nullable','in:latest,deadline,title'],
        ]);
        $statuses = $request->filled('status') ? [$request->query('status')] : ['open', 'in_progress'];
        $query = Project::directoryFor($request->user(), $statuses)->with(['owner:id,name', 'owner.profile']);
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $categoryKeys = array_keys(array_filter(ProjectInput::CATEGORIES,
                static fn (string $label): bool => mb_stripos($label, $term) !== false));
            $query->where(function ($q) use ($term, $categoryKeys) {
                $pattern = "%{$term}%";
                $q->where('title', 'ilike', $pattern)
                    ->orWhere('summary', 'ilike', $pattern)
                    ->orWhereRaw('EXISTS (SELECT FROM jsonb_array_elements_text(skills) AS skill WHERE skill ILIKE ?)', [$pattern])
                    ->orWhereIn('category', $categoryKeys);
            });
        }
        if ($request->filled('category')) $query->where('category', $request->query('category'));
        if ($request->filled('type')) $query->where('project_type', $request->query('type'));
        if ($request->filled('mode')) $query->where('location_mode', $request->query('mode'));
        if ($request->filled('skill')) $query->whereRaw('EXISTS (SELECT FROM jsonb_array_elements_text(skills) s WHERE s ILIKE ?)', [$request->query('skill')]);
        if ($request->filled('deadline')) $query->whereDate('deadline', '<=', $request->query('deadline'));
        match ($request->query('sort')) {
            'deadline' => $query->orderBy('deadline'), 'title' => $query->orderBy('title'),
            default => $query->latest(),
        };
        return $query->withCount('members')->orderBy('id')->paginate($request->integer('per_page', 12));
    }

    public function store(Request $request)
    {
        $data = $request->validate(ProjectInput::rules());
        $project = DB::transaction(function () use ($data, $request) {
            $project = Project::create($data + [
                'public_id' => (string) Str::uuid(), 'tenant_id' => $request->user()->current_tenant_id,
                'owner_id' => $request->user()->id, 'status' => 'open',
            ]);
            // Owners are first-class members so they can comment and manage their workspace under RLS.
            ProjectMember::create(['tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'user_id' => $request->user()->id, 'role' => 'owner', 'member_status' => 'active']);
            ProjectWorkflow::record($project, $request->user(), 'published');
            return $project;
        });
        return response()->json($project->load(['owner:id,name', 'owner.profile'])->loadCount('members'), 201);
    }

    public function show(Request $request, string $publicId, CampusModules $modules)
    {
        $teamEnabled = $modules->allows($request->user(), ['projects']);
        $relations = ['owner:id,name', 'owner.profile', 'members.user:id,name', 'members.user.profile'];
        if ($teamEnabled) array_push($relations, 'tasks', 'comments.user:id,name', 'comments.user.profile');
        $project = Project::with($relations)
            ->withCount('members')->where('public_id', $publicId)->where('tenant_id', $request->user()->current_tenant_id)->firstOrFail();
        $this->authorize('view', $project);
        if ($teamEnabled && (int) $project->owner_id === (int) $request->user()->id) {
            $project->setRelation('applications', $project->applications()->with(['user:id,name', 'user.profile'])->latest()->get());
        }
        $project->setRelation('my_application', $project->applications()->where('user_id', $request->user()->id)->first());
        $project->setRelation('my_membership', ProjectMember::where('project_id', $project->id)->where('user_id', $request->user()->id)->first());
        $project->workflow_stage = ProjectWorkflow::stage($project);
        if (!$teamEnabled) {
            $project->setRelation('tasks',collect());
            $project->setRelation('comments',collect());
            $project->stage_actions = [];
            $project->stage_history = [];
            return $project;
        }
        $project->stage_actions = ProjectWorkflow::actions($project, $request->user(), $project->workflow_stage);
        $project->stage_history = DB::table('project_events')->where('project_id',$project->id)->latest('id')->limit(20)
            ->get(['stage','note','evidence_url','created_at']);
        return $project;
    }

    public function apply(Request $request, string $publicId)
    {
        $data = $request->validate(['message' => ['nullable','string','max:1500']]);
        try {
            $application = DB::transaction(function () use ($publicId, $request, $data) {
                $project = Project::where('public_id', $publicId)
                    ->where('tenant_id', $request->user()->current_tenant_id)
                    ->firstOrFail()->lockForChanges();
                $this->authorize('apply', $project);
                abort_unless(User::whereKey($project->owner_id)->unblockedFor($request->user())->exists(), 403);
                abort_if($project->members()->count() >= $project->member_limit, 409, 'Kapasitas tim sudah penuh.');
                abort_if(ProjectMember::where('project_id', $project->id)->where('user_id', $request->user()->id)->exists(), 409, 'Kamu sudah diundang atau menjadi anggota proyek.');
                abort_if(ProjectApplication::where('project_id', $project->id)->where('user_id', $request->user()->id)->exists(), 409, 'Kamu sudah mengajukan diri untuk proyek ini.');
                $application = ProjectApplication::create([
                    'public_id' => (string) Str::uuid(), 'tenant_id' => $project->tenant_id,
                    'project_id' => $project->id, 'user_id' => $request->user()->id,
                    'message' => $data['message'] ?? null, 'status' => 'pending',
                ]);
                UserNotification::deliver([
                    'tenant_id' => $project->tenant_id, 'user_id' => $project->owner_id, 'type' => 'project_application',
                    'title' => 'Ada mahasiswa yang tertarik', 'body' => $request->user()->name.' mengajukan diri untuk '.$project->title,
                    'data' => ['project_id' => $project->public_id, 'application_id' => $application->public_id, 'actor_id' => $request->user()->id],
                ]);
                return $application;
            });
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) === '23505') {
                return response()->json(['message' => 'Kamu sudah mengajukan diri untuk proyek ini.'], 409);
            }
            throw $exception;
        }
        return response()->json(['message' => 'Pengajuan terkirim.', 'application' => $application], 201);
    }

    public function myProjects(Request $request)
    {
        $request->validate(['tab' => ['nullable','in:owned,joined,pending,completed']]);
        $userId = $request->user()->id;
        $projects = Project::where('tenant_id', $request->user()->current_tenant_id)->withCount('members')
            ->with(['owner:id,name', 'owner.profile']);
        match ($request->query('tab')) {
            'owned' => $projects->where('owner_id', $userId),
            'joined' => $projects->where('owner_id', '!=', $userId)->whereHas('members', fn ($m) => $m->where('user_id', $userId)),
            'pending' => $projects->where(fn ($q) => $q->whereHas('applications', fn ($a) => $a->where('user_id', $userId)->where('status', 'pending'))
                ->orWhereIn('id', ProjectMember::where('user_id', $userId)->where('member_status','invited')->select('project_id'))),
            default => $projects->where(fn ($q) => $q->where('owner_id', $userId)->orWhereHas('members', fn ($m) => $m->where('user_id', $userId))),
        };
        if ($request->query('tab') === 'completed') $projects->where('status','completed');
        return $projects->latest()->paginate(20);
    }

    public function acceptApplication(Request $request, string $applicationId)
    {
        DB::transaction(function () use ($applicationId, $request) {
            $application = ProjectApplication::where('public_id', $applicationId)->lockForUpdate()->firstOrFail();
            $project = Project::findOrFail($application->project_id)->lockForChanges();
            $this->authorize('update', $project);
            abort_unless(in_array($project->status, ['open', 'in_progress'], true), 409, 'Proyek tidak menerima anggota baru.');
            abort_unless($application->status === 'pending', 409, 'Pengajuan sudah diproses.');
            abort_unless(User::whereKey($application->user_id)->unblockedFor($request->user())->exists(), 403);
            abort_if($project->members()->where('user_id', $application->user_id)->exists(), 409, 'Mahasiswa sudah bergabung.');
            abort_if($project->members()->where('member_status', 'active')->count() >= $project->member_limit, 409, 'Kapasitas tim sudah penuh.');
            $application->update(['status' => 'accepted']);
            AuditTrail::record($request->user(), 'application.accepted', $application->public_id);
            ProjectMember::updateOrCreate(
                ['tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'user_id' => $application->user_id],
                ['role' => 'contributor', 'member_status' => 'active']
            );
            UserNotification::deliver([
                'tenant_id' => $project->tenant_id, 'user_id' => $application->user_id, 'type' => 'application_accepted',
                'title' => 'Pengajuan diterima', 'body' => 'Kamu bergabung dengan proyek '.$project->title,
                'data' => ['project_id' => $project->public_id],
            ]);
        });
        return response()->json(['message' => 'Anggota berhasil ditambahkan.']);
    }

    public function inviteMember(Request $request, string $publicId)
    {
        $project = Project::where('public_id', $publicId)->where('tenant_id', $request->user()->current_tenant_id)->firstOrFail();
        $this->authorize('update', $project);
        abort_unless($project->status === 'open' || $project->status === 'in_progress', 409, 'Proyek tidak menerima anggota baru.');
        $data = $request->validate(['user_id' => ['required', 'integer']]);
        $target = User::whereKey($data['user_id'])->whereHas('profile')->unblockedFor($request->user())->where('current_tenant_id', $project->tenant_id)->whereNotNull('email_verified_at')->where('is_suspended', false)->firstOrFail();
        abort_if($target->id === $request->user()->id, 422, 'Kamu sudah menjadi pemilik proyek.');
        abort_if(ProjectMember::where('project_id', $project->id)->where('user_id', $target->id)->where('member_status', 'active')->exists(), 409, 'Mahasiswa sudah menjadi anggota proyek.');
        DB::transaction(function () use ($project, $target, $request) {
            $lockedProject = $project->lockForChanges();
            $this->authorize('update', $lockedProject);
            abort_if(ProjectApplication::where('project_id',$project->id)->where('user_id',$target->id)->where('status','pending')->exists(),
                409, 'Mahasiswa sudah mengajukan diri. Tinjau pengajuannya.');
            abort_unless(in_array($lockedProject->status, ['open', 'in_progress'], true), 409, 'Proyek tidak menerima anggota baru.');
            abort_if($lockedProject->members()->where('member_status', 'active')->count() >= $lockedProject->member_limit, 409, 'Kapasitas tim sudah penuh.');
            $membership = ProjectMember::where('project_id', $lockedProject->id)->where('user_id', $target->id)->first();
            if ($membership) {
                abort(409, 'Mahasiswa sudah diundang atau menjadi anggota.');
            }
            ProjectMember::create(['tenant_id' => $lockedProject->tenant_id, 'project_id' => $lockedProject->id, 'user_id' => $target->id, 'role' => 'contributor', 'member_status' => 'invited']);
            UserNotification::deliver([
                'tenant_id' => $lockedProject->tenant_id, 'user_id' => $target->id, 'type' => 'project_invitation',
                'title' => 'Undangan bergabung ke proyek', 'body' => $request->user()->name.' mengundangmu ke proyek '.$lockedProject->title,
                'data' => ['project_id' => $lockedProject->public_id, 'actor_id' => $request->user()->id],
            ]);
        });
        return response()->json(['message' => 'Undangan proyek dikirim.']);
    }


    public function acceptInvitation(Request $request, string $publicId)
    {
        $project = Project::where('public_id', $publicId)->where('tenant_id', $request->user()->current_tenant_id)->firstOrFail();
        abort_unless(in_array($project->status, ['open', 'in_progress'], true), 409, 'Proyek tidak menerima anggota baru.');
        DB::transaction(function () use ($project, $request) {
            $lockedProject = $project->lockForChanges();
            abort_unless(in_array($lockedProject->status, ['open', 'in_progress'], true), 409, 'Proyek tidak menerima anggota baru.');
            $membership = ProjectMember::where('project_id', $lockedProject->id)
                ->where('user_id', $request->user()->id)
                ->where('member_status', 'invited')->lockForUpdate()->firstOrFail();
            abort_unless(User::whereKey($lockedProject->owner_id)->unblockedFor($request->user())->exists(), 403);
            abort_if($lockedProject->members()->where('member_status', 'active')->count() >= $lockedProject->member_limit, 409, 'Kapasitas tim sudah penuh.');
            $membership->update(['member_status' => 'active']);
            AuditTrail::record($request->user(), 'invitation.accepted', $project->public_id);
            UserNotification::deliver([
                'tenant_id' => $lockedProject->tenant_id, 'user_id' => $lockedProject->owner_id, 'type' => 'project_invite_accepted',
                'title' => 'Undangan diterima', 'body' => $request->user()->name.' menerima undangan ke proyek '.$lockedProject->title,
                'data' => ['project_id' => $lockedProject->public_id],
            ]);
        });
        return response()->json(['message' => 'Kamu resmi bergabung ke proyek.']);
    }
    public function complete(Request $request, string $publicId)
    {
        $result = DB::transaction(function () use ($request, $publicId) {
            $project = Project::where('public_id', $publicId)
                ->where('tenant_id', $request->user()->current_tenant_id)
                ->firstOrFail()->lockForChanges();
            $this->authorize('update', $project);
            abort_if($project->status === 'completed', 409, 'Proyek sudah diselesaikan.');
            abort_if(ProjectWorkflow::stage($project) === 'revision_requested', 409, 'Tunggu sampai hasil revisi diserahkan.');
            abort_unless(in_array($project->status, ['open', 'in_progress'], true), 409, 'Status proyek tidak dapat diselesaikan.');
            abort_if(ProjectTask::where('project_id', $project->id)->where('status', '!=', 'done')->exists(), 409, 'Selesaikan semua tugas sebelum menutup proyek.');

            $submission = DB::table('project_events')->where('project_id',$project->id)->where('stage','submitted')->latest('id')->first();
            $project->update(['status' => 'completed']);
            ProjectWorkflow::record($project, $request->user(), 'completed');
            $members = ProjectMember::where('project_id', $project->id)->where('member_status', 'active')->get();
            foreach ($members as $member) {
                $record = new PortfolioRecord([
                    'project_id'=>$project->id, 'user_id'=>$member->user_id,
                    'public_id'=>(string) Str::uuid(), 'tenant_id'=>$project->tenant_id, 'title'=>$project->title,
                    'description'=>$project->summary, 'skills'=>$project->skills ?? [], 'verification_status'=>'verified',
                    'visibility'=>'private', 'verified_at'=>now(), 'project_role'=>$member->role,
                    'started_at'=>$member->created_at, 'confirmed_by'=>$request->user()->id, 'evidence_url'=>$submission?->evidence_url,
                ]);
                $record->updateTimestamps();
                // A private record belongs to the recipient, so the owner inserts without RETURNING.
                if (PortfolioRecord::query()->insertOrIgnore($record->getAttributes())) {
                    AuditTrail::record($request->user(), 'portfolio.verified', $record->public_id);
                }
                UserNotification::deliver([
                    'tenant_id' => $project->tenant_id, 'user_id' => $member->user_id,
                    'type' => 'project_completed', 'title' => 'Kontribusimu tercatat',
                    'body' => 'Proyek '.$project->title.' ditandai selesai oleh pemilik proyek. Rekam jejaknya tersedia di portofoliomu.',
                    'data' => ['project_id' => $project->public_id],
                ]);
            }
            return ['project' => $project->fresh(), 'records_created' => $members->count()];
        });

        return response()->json(['message' => 'Proyek diselesaikan dan rekam kontribusi tim dibuat.', ...$result]);
    }

}
