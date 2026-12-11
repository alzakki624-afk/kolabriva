<?php

namespace App\Services;

use App\Models\PortfolioRecord;
use Illuminate\Support\Facades\Crypt;

final class PortfolioSharing
{
    public static function setAudience(PortfolioRecord $record, string $audience, bool $rotate = false): void
    {
        $record->visibility = $audience;
        if ($audience !== 'link') {
            $record->share_digest = null;
            $record->share_secret = null;
        } elseif ($rotate || !$record->share_secret) {
            $token = bin2hex(random_bytes(32));
            $record->share_digest = hash('sha256', $token);
            $record->share_secret = Crypt::encryptString($token);
        }
        $record->save();
    }

    /** Only call on records selected by their owner. Links are relative to the current deployment. */
    public static function forOwner(PortfolioRecord $record): PortfolioRecord
    {
        if ($record->visibility === 'link' && $record->share_secret) {
            $record->share_path = '/karya/'.$record->public_id.'#'.Crypt::decryptString($record->share_secret);
        }
        return $record;
    }
}
