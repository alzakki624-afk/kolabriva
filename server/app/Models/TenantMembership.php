<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantMembership extends Model
{
    protected $fillable = ['tenant_id', 'user_id', 'role', 'status', 'joined_at'];
    protected function casts(): array { return ['joined_at' => 'datetime']; }
    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function user() { return $this->belongsTo(User::class); }
}
