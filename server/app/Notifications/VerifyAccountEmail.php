<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;

#[Tries(3), Backoff(30, 120)]
class VerifyAccountEmail extends VerifyEmail implements ShouldQueueAfterCommit, ShouldBeEncrypted
{
    public function shouldSend(User $user, string $channel): bool
    {
        return !$user->is_suspended && !$user->hasVerifiedEmail();
    }
}
