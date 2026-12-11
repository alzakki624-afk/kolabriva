<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Services\AuditTrail;
use App\Services\TaskPlanner;
use App\Services\TenantContext;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class TaskPlanController extends Controller
{
    public function generate(Request $request, string $publicId, TenantContext $context, TaskPlanner $planner)
    {
        $data = $request->validate([
            'goal' => ['nullable','string','max:500','not_regex:/[\w.+-]+@[\w.-]+\.[\w-]+|https?:\/\/|(?:\+?\d[\s().-]*){8,}/iu'],
            'goal_approved' => ['sometimes', 'boolean'],
        ], ['goal.not_regex' => 'Hapus alamat email, tautan, atau nomor kontak dari tujuan proyek.']);
        if (!empty($data['goal']) && !$request->boolean('goal_approved')) {
            throw ValidationException::withMessages(['goal' => 'Tinjau tujuan yang akan dikirim ke penyedia AI.']);
        }
        $user = $request->user();
        $project = $context->run($user, function () use ($publicId) {
            $project = Project::where('public_id', $publicId)->firstOrFail();
            $this->authorize('update', $project);
            abort_unless(in_array($project->status, ['open','in_progress'], true), 409, 'Proyek ini sudah ditutup.');
            return $project;
        });

        $lock = Cache::lock('task-plan:'.$user->id.':'.$project->id, (int) config('services.ai.timeout') + 15);
        abort_unless($lock->get(), 409, 'Usulan sebelumnya masih diproses.');
        try {
            $tasks = $planner->suggest($project, $data['goal'] ?? null);
        } catch (Throwable $failure) {
            Log::warning('Task planner unavailable', ['exception' => $failure::class]);
            return response()->json(['message' => 'Usulan AI belum tersedia. Coba kembali atau tambahkan tugas secara manual.'], 503);
        } finally {
            $lock->release();
        }
        $expires = now()->addMinutes(20);
        $token = Crypt::encryptString(json_encode([
            'purpose' => 'task_plan', 'id' => (string) Str::uuid(), 'owner' => $user->id, 'tenant' => $user->current_tenant_id,
            'project' => $publicId, 'count' => count($tasks), 'expires' => $expires->timestamp,
        ], JSON_THROW_ON_ERROR));
        return response()->json(['proposal' => $token, 'expires_at' => $expires->toIso8601String(), 'tasks' => $tasks]);
    }

    public function apply(Request $request, string $publicId)
    {
        $data = $request->validate([
            'proposal' => ['required','string','max:3000'], 'tasks' => ['required','array','list','min:1','max:5'],
            'tasks.*' => ['required','array:slot,title,details,role,estimated_hours,depends_on,assigned_to'],
            'tasks.*.slot' => ['required','integer','between:1,5','distinct'],
            'tasks.*.title' => ['required','string','min:3','max:180'],
            'tasks.*.details' => ['nullable','string','max:800'],
            'tasks.*.role' => ['required','string','max:80'],
            'tasks.*.estimated_hours' => ['required','integer','between:1,80'],
            'tasks.*.depends_on' => ['nullable','integer','between:1,4'],
            'tasks.*.assigned_to' => ['nullable','integer','min:1'],
        ]);
        $user = $request->user();
        $project = Project::where('public_id', $publicId)->firstOrFail();
        $this->authorize('update', $project);
        try {
            $plan = json_decode(Crypt::decryptString($data['proposal']), true);
        } catch (DecryptException) {
            $plan = null;
        }
        abort_unless(($plan['purpose'] ?? null) === 'task_plan' && $plan['owner'] === $user->id
            && $plan['tenant'] === $user->current_tenant_id && $plan['project'] === $publicId, 422, 'Usulan tidak berlaku untuk proyek ini.');

        return DB::transaction(fn () => $this->commit($project, $request, $plan, $data['tasks']));
    }

    private function commit(Project $project, Request $request, array $plan, array $rows)
    {
        $user = $request->user();
        $project->lockForChanges();
        $choices = [];
        foreach ($rows as $row) {
            $slot = (int) $row['slot'];
            abort_if($slot > $plan['count'], 422, 'Nomor tugas tidak ada pada usulan.');
            $choices[$slot] = [
                'title' => $row['title'], 'details' => $row['details'] ?? null, 'role' => $row['role'],
                'hours' => (int) $row['estimated_hours'], 'dependency' => isset($row['depends_on']) ? (int) $row['depends_on'] : null,
                'assignee' => isset($row['assigned_to']) ? (int) $row['assigned_to'] : null,
            ];
        }
        ksort($choices);
        $digest = hash('sha256', json_encode($choices, JSON_THROW_ON_ERROR));
        $existing = ProjectTask::where('project_id', $project->id)->where('ai_plan_id', $plan['id'])->orderBy('ai_plan_slot')->get();
        if ($existing->isNotEmpty()) {
            abort_unless(hash_equals($existing->first()->ai_plan_digest, $digest), 409, 'Usulan ini sudah digunakan dengan pilihan berbeda.');
            return response()->json(['task_ids' => $existing->modelKeys(), 'replayed' => true]);
        }
        abort_if($plan['expires'] <= now()->timestamp, 410, 'Usulan kedaluwarsa. Buat usulan baru.');
        abort_unless(in_array($project->status, ['open','in_progress'], true), 409, 'Proyek ini sudah ditutup.');
        $active = $project->members()->pluck('user_id')->all();
        $ids = [];
        foreach ($choices as $slot => $task) {
            $dependency = $task['dependency'];
            if ($dependency !== null && !isset($ids[$dependency])) {
                throw ValidationException::withMessages(['tasks' => 'Pilih tugas pendahulu atau hapus ketergantungannya.']);
            }
            abort_if($task['assignee'] !== null && !in_array($task['assignee'], $active, true), 422, 'Pilih penanggung jawab dari anggota aktif.');
            $created = ProjectTask::create([
                'project_id' => $project->id, 'tenant_id' => $project->tenant_id, 'created_by' => $user->id,
                'assigned_to' => $task['assignee'], 'title' => $task['title'], 'details' => $task['details'], 'status' => 'todo',
                'ai_plan_id' => $plan['id'], 'ai_plan_slot' => $slot, 'ai_plan_digest' => $digest,
                'planning_notes' => ['role' => $task['role'], 'estimated_hours' => $task['hours'], 'depends_on' => $ids[$dependency] ?? null],
            ]);
            $ids[$slot] = $created->id;
        }
        AuditTrail::record($user, 'project.task_plan_applied', $project->public_id);
        return response()->json(['task_ids' => array_values($ids), 'replayed' => false], 201);
    }
}
