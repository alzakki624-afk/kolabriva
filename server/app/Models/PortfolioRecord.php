<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortfolioRecord extends Model
{
    protected $hidden = ['share_digest','share_secret'];
    protected $fillable = ['public_id', 'tenant_id', 'user_id', 'project_id', 'title', 'description', 'skills', 'evidence_url', 'verification_status', 'visibility', 'verified_at',
        'project_role','started_at','confirmed_by'];
    protected function casts(): array { return ['skills' => 'array', 'verified_at' => 'datetime']; }
}
