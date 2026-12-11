<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    protected $fillable = ['public_id', 'name', 'slug', 'logo_url', 'status', 'settings'];
    protected function casts(): array { return ['settings' => 'array']; }
    public function memberships() { return $this->hasMany(TenantMembership::class); }
    public function projects() { return $this->hasMany(Project::class); }
}
