<?php

namespace Tests\Unit;

use App\Models\Project;
use App\Models\User;
use App\Policies\ProjectPolicy;
use Tests\TestCase;

class ProjectPolicyTest extends TestCase
{
    public function test_user_cannot_update_project_from_another_tenant(): void
    {
        $user = new User(['name' => 'Mahasiswa']);
        $user->id = 7;
        $user->current_tenant_id = 10;

        $project = new Project(['tenant_id' => 11, 'owner_id' => 7, 'status' => 'open']);

        $this->assertFalse((new ProjectPolicy())->update($user, $project));
    }

    public function test_only_project_owner_can_update_project(): void
    {
        $user = new User(['name' => 'Mahasiswa']);
        $user->id = 7;
        $user->current_tenant_id = 10;

        $project = new Project(['tenant_id' => 10, 'owner_id' => 8, 'status' => 'open']);

        $this->assertFalse((new ProjectPolicy())->update($user, $project));
    }
}
