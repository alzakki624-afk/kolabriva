<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectApplication;
use App\Models\ProjectMember;
use App\Models\UserNotification;
use App\Services\AuditTrail;
use Illuminate\Http\Request;

class ProjectDecisionController extends Controller
{
    public function declineApplication(Request $request, string $applicationId)
    {
        $application = ProjectApplication::where('public_id', $applicationId)->firstOrFail();
        $project = Project::findOrFail($application->project_id);
        $this->authorize('update', $project);
        $updated = ProjectApplication::whereKey($application->id)->where('status', 'pending')->update(['status' => 'rejected']);
        abort_unless($updated, 409, 'Pengajuan sudah diproses.');
        AuditTrail::record($request->user(), 'application.rejected', $applicationId);
        UserNotification::deliver([
            'tenant_id' => $project->tenant_id, 'user_id' => $application->user_id, 'type' => 'application_rejected',
            'title' => 'Pengajuan belum diterima', 'body' => 'Pengajuanmu untuk '.$project->title.' belum diterima.',
            'data' => ['project_id' => $project->public_id, 'application_id' => $applicationId],
        ]);
        return response()->json(['message' => 'Pengajuan ditolak.']);
    }

    public function declineInvitation(Request $request, string $publicId)
    {
        $project = Project::where('public_id', $publicId)->firstOrFail()->lockForChanges();
        $updated = ProjectMember::where('project_id', $project->id)->where('user_id', $request->user()->id)
            ->where('member_status', 'invited')->update(['member_status' => 'declined']);
        abort_unless($updated, 409, 'Undangan tidak lagi menunggu jawaban.');
        AuditTrail::record($request->user(), 'invitation.declined', $publicId);
        UserNotification::deliver([
            'tenant_id' => $project->tenant_id, 'user_id' => $project->owner_id, 'type' => 'project_invite_declined',
            'title' => 'Undangan ditolak', 'body' => $request->user()->name.' menolak undangan ke '.$project->title.'.',
            'data' => ['project_id' => $publicId],
        ]);
        return response()->json(['message' => 'Undangan ditolak.']);
    }
}
