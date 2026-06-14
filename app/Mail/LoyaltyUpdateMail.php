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

class LoyaltyUpdateMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Member $member,
        public int $pointsChanged,
        public string $type,
        public string $reason
    ) {}

    public function envelope(): Envelope
    {
        if (blank($this->member->fallback_email)) {
            throw new Exception('Cannot send loyalty email: member #'.$this->member->id.' has no fallback email.');
        }

        return new Envelope(
            to: $this->member->fallback_email,
            subject: $this->type === 'gift' ? __('Points Gifted from Bourgo Arena') : __('Loyalty Balance Adjusted'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.loyalty.update',
        );
    }

    public function failed(?Exception $e = null): void
    {
        Log::error('Failed to send loyalty update mail', [
            'member_id' => $this->member->id,
            'type' => $this->type,
            'points_changed' => $this->pointsChanged,
            'error' => $e?->getMessage(),
        ]);
    }
}
