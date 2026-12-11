<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    protected $fillable = ['tenant_id', 'user_id', 'type', 'title', 'body', 'data', 'read_at'];
    protected function casts(): array { return ['data' => 'array', 'read_at' => 'datetime']; }

    public static function deliver(array $attributes): void
    {
        $notification = new self($attributes);
        $notification->updateTimestamps();
        // Cross-user delivery has INSERT permission. RETURNING would also need the recipient's SELECT permission.
        static::query()->insert($notification->getAttributes());
    }
}
