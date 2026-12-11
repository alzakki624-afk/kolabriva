<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return (int) $user->current_tenant_id === (int) $project->tenant_id;
    }

    public function update(User $user, Project $project): bool
    {
        return (int) $user->current_tenant_id === (int) $project->tenant_id && (int) $user->id === (int) $project->owner_id;
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->update($user, $project) && $project->status !== 'in_progress';
    }

    public function apply(User $user, Project $project): bool
    {
        return (int) $user->current_tenant_id === (int) $project->tenant_id
            && (int) $user->id !== (int) $project->owner_id
            && $project->status === 'open'
            && $project->deadline?->isFuture() !== false;
    }
}
