<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectComment;
use App\Models\ProjectMember;
use App\Models\ProjectTask;
use App\Services\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkspaceController extends Controller
{
    private function memberProject(Request $request, string $publicId): Project
    {
        $project = Project::where('public_id', $publicId)->where('tenant_id', $request->user()->current_tenant_id)->firstOrFail();
        $isMember = (int) $project->owner_id === (int) $request->user()->id || ProjectMember::where('project_id', $project->id)->where('user_id', $request->user()->id)->where('member_status', 'active')->exists();
        abort_unless($isMember, 403);
        return $project;
    }

    public function createTask(Request $request, string $publicId)
    {
        $project = $this->memberProject($request, $publicId)->lockForChanges();
        abort_unless(in_array($project->status,['open','in_progress'],true), 409, 'Papan tugas proyek ini ditutup.');
        $data = $request->validate(['title' => ['required','string','min:3','max:180'], 'details' => ['nullable','string','max:3000'], 'assigned_to' => ['nullable','integer'], 'due_at' => ['nullable','date']]);
        if (!empty($data['assigned_to'])) {
            abort_unless(ProjectMember::where('project_id', $project->id)->where('user_id', $data['assigned_to'])->where('member_status', 'active')->exists(), 422, 'Tugas hanya dapat diberikan kepada anggota aktif proyek.');
        }
        $task = ProjectTask::create($data + ['tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'created_by' => $request->user()->id, 'status' => 'todo']);
        AuditTrail::record($request->user(), 'task.created', $task->id);
        return response()->json($task, 201);
    }

    public function updateTask(Request $request, int $taskId)
    {
        $task = ProjectTask::findOrFail($taskId);
        $project = Project::findOrFail($task->project_id)->lockForChanges();
        abort_unless(in_array($project->status,['open','in_progress'],true), 409, 'Papan tugas proyek ini ditutup.');
        $isMember = (int) $project->owner_id === (int) $request->user()->id || ProjectMember::where('project_id', $project->id)->where('user_id', $request->user()->id)->where('member_status', 'active')->exists();
        abort_unless($isMember, 403);
        $data = $request->validate(['status' => ['required', Rule::in(['todo','in_progress','review','blocked','done'])]]);
        $task->update($data);
        AuditTrail::record($request->user(), 'task.'.$task->status, $task->id);
        return response()->json($task);
    }

    public function comment(Request $request, string $publicId)
    {
        $project = $this->memberProject($request, $publicId)->lockForChanges();
        abort_unless(in_array($project->status,['open','in_progress'],true), 409, 'Diskusi proyek ini ditutup.');
        $data = $request->validate(['body' => ['required','string','min:1','max:3000']]);
        $comment = ProjectComment::create(['tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'user_id' => $request->user()->id, 'body' => $data['body']]);
        return response()->json($comment->load(['user:id,name', 'user.profile']), 201);
    }
}
