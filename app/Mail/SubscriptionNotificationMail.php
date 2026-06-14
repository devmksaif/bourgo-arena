<?php

namespace App\Mail;

use App\Models\Subscription;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SubscriptionNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Subscription $subscription,
        public string $notificationType,
    ) {}

    public function envelope(): Envelope
    {
        if (blank($this->subscription->member?->fallback_email)) {
            throw new Exception('Cannot send subscription notification: subscription #'.$this->subscription->id.' has no member or no fallback email.');
        }

        return new Envelope(
            to: $this->subscription->member->fallback_email,
            subject: $this->getMailSubject(),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.subscription.notification',
        );
    }

    public function failed(?Exception $e = null): void
    {
        Log::error('Failed to send subscription notification mail', [
            'subscription_id' => $this->subscription->id,
            'type' => $this->notificationType,
            'error' => $e?->getMessage(),
        ]);
    }

    private function getMailSubject(): string
    {
        return match ($this->notificationType) {
            'enrolled' => __('Subscription Activated'),
            'suspended' => __('Subscription Suspended'),
            'resumed' => __('Subscription Resumed'),
            'expiry-reminder' => __('Subscription Expiry Reminder'),
            default => __('Subscription Update'),
        };
    }
}
