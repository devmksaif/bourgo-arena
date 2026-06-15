<?php

namespace App\Mail;

use App\Models\Member;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SubscriptionActivatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Member $member,
        public string $planName,
        public bool $isForChild = false,
        public string $childName = '',
        public ?string $startsAt = null,
    ) {}

    public function envelope(): Envelope
    {
        if (blank($this->member->fallback_email)) {
            throw new Exception('Cannot send subscription email: member #'.$this->member->id.' has no fallback email.');
        }

        $subject = $this->isForChild
            ? __(':child\'s Subscription Activated', ['child' => $this->childName])
            : __('Your Subscription is Active');

        return new Envelope(
            to: $this->member->fallback_email,
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.subscription.activated',
        );
    }

    public function failed(?Exception $e = null): void
    {
        Log::error('Failed to send subscription activated mail', [
            'member_id' => $this->member->id,
            'plan_name' => $this->planName,
            'error' => $e?->getMessage(),
        ]);
    }
}
