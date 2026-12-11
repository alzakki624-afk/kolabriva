<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Password;

#[Tries(3), Backoff(30, 120)]
class ResetAccountPassword extends ResetPassword implements ShouldQueueAfterCommit, ShouldBeEncrypted
{
    public function shouldSend(User $user, string $channel): bool
    {
        return !$user->is_suspended && Password::broker()->tokenExists($user, $this->token);
    }
}
