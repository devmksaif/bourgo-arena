<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Mail\BanNotification;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

final class BanUserAction
{
    public function execute(User $user, string $reason): void
    {
        $user->update([
            'banned_at' => now(),
            'ban_reason' => $reason,
        ]);

        Mail::to($user->email)->queue(new BanNotification($user, $reason));
    }
}
