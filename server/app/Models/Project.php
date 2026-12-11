<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Project extends Model
{
    protected $fillable = [
        'public_id', 'tenant_id', 'owner_id', 'title', 'summary', 'description', 'category',
        'project_type', 'status', 'compensation_type', 'budget_min', 'budget_max', 'location_mode',
        'location_label', 'skills', 'member_limit', 'deadline', 'is_featured',
    ];

    protected function casts(): array
    {
        return ['skills' => 'array', 'deadline' => 'datetime', 'is_featured' => 'boolean', 'budget_min' => 'decimal:2', 'budget_max' => 'decimal:2'];
    }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }

    public function scopeDirectoryFor(Builder $query, User $viewer, array $statuses = ['open', 'in_progress']): Builder
    {
        return $query->where('tenant_id', $viewer->current_tenant_id)
            ->whereIn('status', $statuses)
            ->whereHas('owner', fn (Builder $owners) => $owners->where('is_suspended', false)->unblockedFor($viewer));
    }
    public function applications(): HasMany { return $this->hasMany(ProjectApplication::class); }
    public function members(): HasMany { return $this->hasMany(ProjectMember::class)->where('member_status', 'active'); }
    public function tasks(): HasMany { return $this->hasMany(ProjectTask::class)->orderBy('position'); }
    public function comments(): HasMany { return $this->hasMany(ProjectComment::class); }

    /** Serialize capacity and task changes inside the transaction established by TenantContext. */
    public function lockForChanges(): self
    {
        // A project row lock requires UPDATE visibility, which RLS reserves for the owner.
        DB::select('SELECT pg_advisory_xact_lock(CAST(? AS bigint))', [$this->getKey()]);
        return $this->refresh();
    }
}
