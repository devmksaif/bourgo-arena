<?php

namespace App\Notifications;

use App\Channels\SmsChannel;
use App\Models\Member;
use App\Models\MemberNotification;
use App\Models\Plan;
use App\Services\Members\PushNotificationService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class SubscriptionActivatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public Member $member,
        public Plan $plan,
    ) {}

    public function via(object $notifiable): array
    {
        $recipient = $this->resolveRecipient();
        $channels = [];

        if ($recipient->email_verified_at) {
            $channels[] = 'mail';
        } elseif ($recipient->phone_verified_at || $recipient->phone) {
            $channels[] = SmsChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): mixed
    {
        if (blank(config('mail.default')) || blank($notifiable->routeNotificationForMail())) {
            return null;
        }

        $recipient = $this->resolveRecipient();
        $name = $recipient === $this->member ? $recipient->name : $this->member->name;

        return (new MailMessage)
            ->subject($recipient === $this->member
                ? __('Your subscription is active!')
                : __(":name's subscription is active!", ['name' => $name]))
            ->greeting(__('Hi :name!', ['name' => $recipient->name]))
            ->line($recipient === $this->member
                ? __('Your subscription to :plan is now active.', ['plan' => $this->plan->name])
                : __(":child's subscription to :plan is now active.", ['child' => $name, 'plan' => $this->plan->name]))
            ->line(__('You can now enjoy all the benefits included in your plan.'))
            ->action(__('View Subscription'), Route::has('admin.subscriptions.dashboard')
                ? route('admin.subscriptions.dashboard')
                : url('/admin/subscriptions'));
    }

    public function toSms(object $notifiable): string
    {
        $recipient = $this->resolveRecipient();
        $name = $recipient === $this->member ? $recipient->name : $this->member->name;

        return $recipient === $this->member
            ? __('Your subscription to :plan is now active!', ['plan' => $this->plan->name])
            : __(":child's subscription to :plan is now active!", ['child' => $name, 'plan' => $this->plan->name]);
    }

    public function toArray(object $notifiable): array
    {
        $recipient = $this->resolveRecipient();
        $name = $recipient === $this->member ? $recipient->name : $this->member->name;

        $title = $recipient === $this->member
            ? __('Subscription Activated')
            : __('Subscription Activated for :name', ['name' => $name]);

        $message = $recipient === $this->member
            ? __('Your subscription to :plan is now active.', ['plan' => $this->plan->name])
            : __(":child's subscription to :plan is now active.", ['child' => $name, 'plan' => $this->plan->name]);

        return [
            'title' => $title,
            'message' => $message,
            'type' => 'subscription',
            'plan_id' => $this->plan->id,
            'plan_name' => $this->plan->name,
            'member_id' => $this->member->id,
        ];
    }

    public function syncToDashboardAndPush(): void
    {
        $recipient = $this->resolveRecipient();
        $name = $recipient === $this->member ? $recipient->name : $this->member->name;

        $title = $recipient === $this->member
            ? __('Subscription Activated')
            : __('Subscription Activated for :name', ['name' => $name]);

        $message = $recipient === $this->member
            ? __('Your subscription to :plan is now active.', ['plan' => $this->plan->name])
            : __(":child's subscription to :plan is now active.", ['child' => $name, 'plan' => $this->plan->name]);

        MemberNotification::query()->create([
            'member_id' => $recipient->id,
            'type' => 'subscription',
            'title' => $title,
            'message' => $message,
            'channel' => 'push',
            'status' => 'delivered',
            'is_read' => false,
            'metadata' => [
                'plan_id' => $this->plan->id,
                'plan_name' => $this->plan->name,
            ],
            'delivered_at' => now(),
        ]);

        $prefs = $recipient->preferences['notifications'] ?? [];

        if (($prefs['push_enabled'] ?? false) && ($prefs['subscriptions'] ?? false)) {
            $tokens = $recipient->deviceTokens()
                ->where('is_active', true)
                ->pluck('token')
                ->toArray();

            if (count($tokens) > 0) {
                app(PushNotificationService::class)->send(
                    tokens: $tokens,
                    title: $title,
                    body: $message,
                    data: [
                        'type' => 'subscription_activated',
                        'member_id' => (string) $recipient->id,
                    ]
                );
            }
        }
    }

    public function failed(?Exception $e = null): void
    {
        Log::error('SubscriptionActivatedNotification failed', [
            'member_id' => $this->member->id,
            'plan_id' => $this->plan->id,
            'error' => $e?->getMessage(),
        ]);
    }

    private function resolveRecipient(): Member
    {
        return $this->member->isChild() ? $this->member->parent : $this->member;
    }
}
