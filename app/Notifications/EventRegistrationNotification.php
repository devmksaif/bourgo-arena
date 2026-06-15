<?php

namespace App\Notifications;

use App\Channels\SmsChannel;
use App\Mail\EventRegistrationMail;
use App\Models\Event;
use App\Models\Member;
use App\Models\MemberNotification;
use App\Services\Members\PushNotificationService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class EventRegistrationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public Member $member,
        public Event $event,
        public string $status,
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
        $recipient = $this->resolveRecipient();
        $isForChild = $recipient->id !== $this->member->id;
        $childName = $isForChild ? $this->member->name : '';
        $eventDate = $this->event->start_date?->format('M d, Y H:i');

        return new EventRegistrationMail(
            member: $this->member,
            eventName: $this->event->name,
            status: $this->status,
            isForChild: $isForChild,
            childName: $childName,
            eventDate: $eventDate,
        );
    }

    public function toSms(object $notifiable): string
    {
        $recipient = $this->resolveRecipient();
        $name = $recipient === $this->member ? $recipient->name : $this->member->name;

        $base = $recipient === $this->member
            ? __('Registered for :event!', ['event' => $this->event->name])
            : __(':child registered for :event!', ['child' => $name, 'event' => $this->event->name]);

        return $this->status === 'waitlisted'
            ? $base.' '.__('(waitlisted — event is full)')
            : $base;
    }

    public function toArray(object $notifiable): array
    {
        $recipient = $this->resolveRecipient();
        $name = $recipient === $this->member ? $recipient->name : $this->member->name;

        $title = $recipient === $this->member
            ? __('Registered for :event', ['event' => $this->event->name])
            : __(':name Registered for :event', ['name' => $name, 'event' => $this->event->name]);

        return [
            'title' => $title,
            'message' => $this->toSms($notifiable),
            'type' => 'event_registration',
            'event_id' => $this->event->id,
            'event_name' => $this->event->name,
            'status' => $this->status,
            'member_id' => $this->member->id,
        ];
    }

    public function syncToDashboardAndPush(): void
    {
        $recipient = $this->resolveRecipient();
        $name = $recipient === $this->member ? $recipient->name : $this->member->name;

        $title = $recipient === $this->member
            ? __('Registered for :event', ['event' => $this->event->name])
            : __(':name Registered for :event', ['name' => $name, 'event' => $this->event->name]);

        $message = $recipient === $this->member
            ? __('You\'re registered for :event.', ['event' => $this->event->name])
            : __(':child is registered for :event.', ['child' => $name, 'event' => $this->event->name]);

        if ($this->status === 'waitlisted') {
            $message .= ' '.__('(waitlisted — event is full)');
        }

        MemberNotification::query()->create([
            'member_id' => $recipient->id,
            'type' => 'event_registration',
            'title' => $title,
            'message' => $message,
            'channel' => 'push',
            'status' => 'delivered',
            'is_read' => false,
            'metadata' => [
                'event_id' => $this->event->id,
                'event_name' => $this->event->name,
                'status' => $this->status,
            ],
            'delivered_at' => now(),
        ]);

        $prefs = $recipient->preferences['notifications'] ?? [];

        if (($prefs['push_enabled'] ?? false) && ($prefs['events'] ?? false)) {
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
                        'type' => 'event_registration',
                        'member_id' => (string) $recipient->id,
                    ]
                );
            }
        }
    }

    public function failed(?Exception $e = null): void
    {
        Log::error('EventRegistrationNotification failed', [
            'member_id' => $this->member->id,
            'event_id' => $this->event->id,
            'error' => $e?->getMessage(),
        ]);
    }

    private function resolveRecipient(): Member
    {
        return $this->member->isChild() ? $this->member->parent : $this->member;
    }
}
