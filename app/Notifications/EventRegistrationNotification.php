<?php

namespace App\Notifications;

use App\Channels\SmsChannel;
use App\Models\Event;
use App\Models\Member;
use App\Models\MemberNotification;
use App\Services\Members\PushNotificationService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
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
        $channels = ['database'];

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
        $name = $recipient === $this->member ? $recipient->name : $this->member->name;

        if (blank($notifiable->routeNotificationForMail())) {
            return null;
        }

        return (new MailMessage)
            ->subject($recipient === $this->member
                ? __('Event Registration')
                : __(":name's Event Registration", ['name' => $name]))
            ->greeting(__('Hi :name!', ['name' => $recipient->name]))
            ->line($recipient === $this->member
                ? __('You\'re registered for :event.', ['event' => $this->event->name])
                : __(':child is registered for :event.', ['child' => $name, 'event' => $this->event->name]))
            ->line($this->status === 'waitlisted'
                ? __('The event is currently full. You\'ve been placed on the waitlist.')
                : __('Your registration is pending confirmation.'))
            ->action(__('View Event'), route('admin.events.index'));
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
            'member_id' => $this->member->id,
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

        $tokens = $this->member->deviceTokens()
            ->where('is_active', true)
            ->pluck('token')
            ->toArray();

        if (count($tokens) > 0) {
            $prefs = $this->member->preferences['notifications'] ?? [];
            if (($prefs['push_enabled'] ?? true) && (! isset($prefs['events']) || $prefs['events'])) {
                app(PushNotificationService::class)->send(
                    tokens: $tokens,
                    title: $title,
                    body: $message,
                    data: [
                        'type' => 'event_registration',
                        'member_id' => (string) $this->member->id,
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
