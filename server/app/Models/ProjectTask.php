<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectTask extends Model
{
    protected $hidden = ['ai_plan_id', 'ai_plan_slot', 'ai_plan_digest'];
    protected $fillable = ['tenant_id', 'project_id', 'created_by', 'assigned_to', 'title', 'details', 'status', 'due_at', 'position',
        'ai_plan_id', 'ai_plan_slot', 'ai_plan_digest', 'planning_notes'];
    protected function casts(): array { return ['due_at' => 'datetime', 'planning_notes' => 'array']; }
}
