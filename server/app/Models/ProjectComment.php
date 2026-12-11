<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectComment extends Model
{
    protected $fillable = ['tenant_id', 'project_id', 'user_id', 'body'];
    public function user() { return $this->belongsTo(User::class); }
}
