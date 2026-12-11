<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\MatchingService;
use App\Services\TenantContext;
use Illuminate\Http\Request;

class MatchingController extends Controller
{
    public function projectCandidates(Request $request, string $publicId, MatchingService $matcher, TenantContext $context)
    {
        $viewer = $request->user();
        [$skills, $profiles] = $context->run($viewer, function () use ($viewer, $publicId) {
            $project = Project::where('public_id', $publicId)->where('tenant_id', $viewer->current_tenant_id)->firstOrFail();
            $this->authorize('update', $project);
            if (!in_array($project->status, ['open','in_progress'], true) || $project->deadline?->isPast()
                || $project->members()->count() >= $project->member_limit) {
                return [[], collect()];
            }
            $profiles = User::select('id','name')->with('profile')->whereHas('profile', fn ($p) =>
                $p->where(fn ($modes) => $modes->whereRaw("COALESCE(jsonb_array_length(availability->'work_modes'), 0) = 0")
                    ->orWhereJsonContains('availability->work_modes', $project->location_mode)))
                ->withCount(['portfolioRecords as experience_count' => fn ($records) => $records->where('verification_status','verified')])
                ->unblockedFor($viewer)
                ->where('current_tenant_id', $project->tenant_id)
                ->where('is_suspended', false)->whereNotNull('email_verified_at')
                ->whereNotIn('id', ProjectMember::where('project_id', $project->id)->select('user_id'))
                ->orderBy('id')->limit(100)->get()->keyBy('id');
            return [$project->skills ?? [], $profiles];
        });
        $candidates = $profiles->map(function (User $user) {
            $hours = $user->profile->availability['hours_per_week'] ?? null;
            return [
                'user_id' => $user->id, 'skills' => $user->profile->skills ?? [],
                'availability_score' => $hours === null ? 0.5 : min(1, $hours / 20),
                'experience_score' => min(1, $user->experience_count / 5),
            ];
        })->values()->all();
        if ($candidates === []) return response()->json([]);

        return collect($matcher->rank($skills, $candidates))
            ->filter(fn ($match) => $profiles->has($match['user_id']))
            ->map(fn ($match) => $match + ['profile' => $profiles->get($match['user_id'])])->values();
    }
}
