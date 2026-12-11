<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ProjectWorkflow
{
    private const OWNER_STEPS = [
        'published'=>['reviewing','forming_team','active','cancelled'],
        'reviewing'=>['forming_team','active','cancelled'],
        'forming_team'=>['active','cancelled'],
        'active'=>['submitted','cancelled'],
        'submitted'=>['revision_requested','cancelled'],
        'revision_requested'=>['submitted','cancelled'],
        'completed'=>['archived'], 'cancelled'=>['archived'],
    ];

    public static function stage(Project $project): string
    {
        $last = DB::table('project_events')->where('project_id', $project->id)->orderByDesc('id')->value('stage');
        if ($last === 'archived') return 'archived';
        if (in_array($project->status, ['completed','cancelled','draft'], true)) return $project->status;
        return $last ?: ($project->status === 'in_progress' ? 'active' : 'published');
    }

    public static function actions(Project $project, User $user, string $stage): array
    {
        if ($project->owner_id === $user->id) return self::OWNER_STEPS[$stage] ?? [];
        if (in_array($stage, ['active','revision_requested'], true) && $project->members()->where('user_id', $user->id)->exists()) {
            return ['submitted'];
        }
        return [];
    }

    public static function record(Project $project, User $user, string $stage, ?string $note = null, ?string $evidence = null): void
    {
        DB::table('project_events')->insert([
            'tenant_id'=>$project->tenant_id, 'project_id'=>$project->id, 'actor_id'=>$user->id,
            'stage'=>$stage, 'note'=>$note, 'evidence_url'=>$evidence,
        ]);
        AuditTrail::record($user, 'project.'.$stage, $project->public_id);
    }
}
