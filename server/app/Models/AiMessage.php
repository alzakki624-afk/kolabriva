<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiMessage extends Model
{
    protected $fillable = ['tenant_id', 'conversation_id', 'user_id', 'role', 'content', 'metadata'];
    protected function casts(): array { return ['metadata' => 'array']; }
}
