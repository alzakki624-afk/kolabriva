<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ContentBlock extends Model
{
    protected $table = 'cms_content';
    protected $primaryKey = 'public_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['kind','slot','title','body','label','href','position','status'];

    public function scopeCards(Builder $query): Builder
    {
        return $query->select(['public_id','kind','slot','title','body','label','href','position','status','image_version','image_alt_text']);
    }

    public function card(string $scope = 'admin'): array
    {
        $card = $this->only($this->fillable);
        $hasImage = $this->kind !== 'navigation' && $this->image_version;
        return $card + ['public_id' => $this->getKey(), 'image_alt_text' => $hasImage ? $this->image_alt_text : null, 'image_url' => $hasImage
            ? "/api/{$scope}/content/{$this->public_id}/image?v={$this->image_version}" : null];
    }
}
