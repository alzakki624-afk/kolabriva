<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiConversation extends Model
{
    protected $fillable = ['public_id', 'tenant_id', 'user_id', 'title', 'last_message_at'];
    protected function casts(): array { return ['last_message_at' => 'datetime']; }
    public function messages() { return $this->hasMany(AiMessage::class, 'conversation_id'); }
}
