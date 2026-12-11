<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class FeatureCover extends Model
{
    protected $table = 'campus_feature_covers';
    protected $primaryKey = 'image_version';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;
    protected $hidden = ['jpeg'];

    public static function url(?string $version, bool $admin): ?string
    {
        $scope = $admin ? 'admin' : 'campus';
        return $version ? "/api/{$scope}/covers/{$version}" : null;
    }
}
