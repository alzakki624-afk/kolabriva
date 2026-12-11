<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    protected $hidden = ['id', 'tenant_id', 'user_id', 'visibility', 'created_at', 'updated_at'];

    protected $fillable = [
        'tenant_id', 'user_id', 'avatar_url', 'faculty', 'study_program', 'semester',
        'bio', 'skills', 'interests', 'availability', 'visibility',
    ];

    protected function casts(): array
    {
        return ['semester' => 'integer', 'skills' => 'array', 'interests' => 'array', 'availability' => 'array'];
    }

    protected function avatarUrl(): Attribute
    {
        // Older Google enrollments stored a third-party URL. Only locally authorized photos are displayed.
        return Attribute::get(static fn (?string $value) => is_string($value)
            && preg_match('~^/api/profile/avatars/[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$~D', $value) ? $value : null);
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    /** Called inside the authenticated tenant transaction by profile and photo writes. */
    public static function lockForOwner(User $actor): self
    {
        $keys = ['tenant_id' => $actor->current_tenant_id, 'user_id' => $actor->getKey()];
        $query = static::where($keys)->lockForUpdate();
        $profile = (clone $query)->first();
        if ($profile) return $profile;

        static::query()->insertOrIgnore($keys + ['created_at' => now(), 'updated_at' => now()]);
        return $query->firstOrFail();
    }
}
