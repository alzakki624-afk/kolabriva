<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

final class CustomFeature extends Model
{
    protected $primaryKey = 'public_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['slug','title','description','fields','position','status'];
    protected $hidden = ['tenant_id'];
    protected function casts(): array { return ['fields' => 'array']; }

    public function cover(): HasOne
    {
        return $this->hasOne(FeatureCover::class, 'feature_id', 'public_id')
            ->select(['feature_id','image_version','image_alt_text']);
    }

    public function card(bool $admin): array
    {
        $cover = $this->cover;
        return $this->attributesToArray() + ['image_url' => FeatureCover::url($cover?->image_version,$admin),
            'image_alt_text' => $cover?->image_alt_text];
    }

    public function lockDefinition(bool $editingSchema = true): void
    {
        // Multiple participants may submit concurrently. A schema edit waits for all pending submissions.
        $function = $editingSchema ? 'pg_advisory_xact_lock' : 'pg_advisory_xact_lock_shared';
        DB::selectOne("SELECT {$function}(hashtextextended(?,0))", ['kolabriva:custom-feature:'.$this->getKey()]);
    }
}
