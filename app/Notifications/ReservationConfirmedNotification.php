<?php

namespace App\Notifications;

use App\Channels\SmsChannel;
use App\Models\ActivitySession;
use App\Models\Member;
use App\Models\MemberNotification;
use App\Services\Members\PushNotificationService;
use Carbon\Carbon;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class ReservationConfirmedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public Member $member,
        public ActivitySession $session,
        public Carbon $date,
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
        $activity = $this->session->activity;

        return (new MailMessage)
            ->subject($recipient === $this->member
                ? __('Reservation Confirmed')
                : __(":name's Reservation Confirmed", ['name' => $name]))
            ->greeting(__('Hi :name!', ['name' => $recipient->name]))
            ->line($recipient === $this->member
                ? __('Your reservation at :activity on :date at :time is confirmed.', [
                    'activity' => $activity?->title ?? __('Activity'),
                    'date' => $this->date->format('M d, Y'),
                    'time' => Carbon::parse($this->session->starts_at)->format('H:i'),
                ])
                : __(":child's reservation at :activity on :date at :time is confirmed.", [
                    'child' => $name,
                    'activity' => $activity?->title ?? __('Activity'),
                    'date' => $this->date->format('M d, Y'),
                    'time' => Carbon::parse($this->session->starts_at)->format('H:i'),
                ]))
            ->action(__('View Reservation'), Route::has('admin.reservations')
                ? route('admin.reservations')
                : url('/admin/reservations'));
    }

    public function toSms(object $notifiable): string
    {
        $recipient = $this->resolveRecipient();
        $name = $recipient === $this->member ? $recipient->name : $this->member->name;
        $activity = $this->session->activity;

        return $recipient === $this->member
            ? __('Reservation at :activity on :date at :time confirmed!', [
                'activity' => $activity?->title ?? __('Activity'),
                'date' => $this->date->format('M d, Y'),
                'time' => Carbon::parse($this->session->starts_at)->format('H:i'),
            ])
            : __(":child's reservation at :activity on :date at :time confirmed!", [
                'child' => $name,
                'activity' => $activity?->title ?? __('Activity'),
                'date' => $this->date->format('M d, Y'),
                'time' => Carbon::parse($this->session->starts_at)->format('H:i'),
            ]);
    }

    public function toArray(object $notifiable): array
    {
        $recipient = $this->resolveRecipient();
        $name = $recipient === $this->member ? $recipient->name : $this->member->name;
        $activity = $this->session->activity;

        $title = $recipient === $this->member
            ? __('Reservation Confirmed')
            : __('Reservation Confirmed for :name', ['name' => $name]);

        return [
            'title' => $title,
            'message' => $this->toSms($notifiable),
            'type' => 'reservation',
            'activity_id' => $activity?->id,
            'activity_title' => $activity?->title,
            'date' => $this->date->toDateString(),
            'member_id' => $this->member->id,
        ];
    }

    public function syncToDashboardAndPush(): void
    {
        $recipient = $this->resolveRecipient();
        $name = $recipient === $this->member ? $recipient->name : $this->member->name;
        $activity = $this->session->activity;

        $title = $recipient === $this->member
            ? __('Reservation Confirmed')
            : __('Reservation Confirmed for :name', ['name' => $name]);

        $message = $recipient === $this->member
            ? __('Your reservation at :activity on :date at :time is confirmed.', [
                'activity' => $activity?->title ?? __('Activity'),
                'date' => $this->date->format('M d, Y'),
                'time' => Carbon::parse($this->session->starts_at)->format('H:i'),
            ])
            : __(":child's reservation at :activity on :date at :time is confirmed.", [
                'child' => $name,
                'activity' => $activity?->title ?? __('Activity'),
                'date' => $this->date->format('M d, Y'),
                'time' => Carbon::parse($this->session->starts_at)->format('H:i'),
            ]);

        MemberNotification::query()->create([
            'member_id' => $recipient->id,
            'type' => 'reservation',
            'title' => $title,
            'message' => $message,
            'channel' => 'push',
            'status' => 'delivered',
            'is_read' => false,
            'metadata' => [
                'activity_id' => $activity?->id,
                'activity_title' => $activity?->title,
                'date' => $this->date->toDateString(),
            ],
            'delivered_at' => now(),
        ]);

        $prefs = $recipient->preferences['notifications'] ?? [];

        if (($prefs['push_enabled'] ?? false) && ($prefs['reservations'] ?? false)) {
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
                        'type' => 'reservation_confirmed',
                        'member_id' => (string) $recipient->id,
                    ]
                );
            }
        }
    }

    public function failed(?Exception $e = null): void
    {
        Log::error('ReservationConfirmedNotification failed', [
            'member_id' => $this->member->id,
            'session_id' => $this->session->id,
            'error' => $e?->getMessage(),
        ]);
    }

    private function resolveRecipient(): Member
    {
        return $this->member->isChild() ? $this->member->parent : $this->member;
    }
}
