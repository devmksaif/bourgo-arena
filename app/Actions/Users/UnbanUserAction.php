<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Mail\UnbanNotification;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

final class UnbanUserAction
{
    public function execute(User $user): void
    {
        $user->update([
            'banned_at' => null,
            'ban_reason' => null,
        ]);

        Mail::to($user->email)->queue(new UnbanNotification($user));
    }
}
