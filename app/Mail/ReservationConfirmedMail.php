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

class ReservationConfirmedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Member $member,
        public string $activityTitle,
        public string $dateFormatted,
        public string $timeFormatted,
        public bool $isForChild = false,
        public string $childName = '',
    ) {}

    public function envelope(): Envelope
    {
        if (blank($this->member->fallback_email)) {
            throw new Exception('Cannot send reservation email: member #'.$this->member->id.' has no fallback email.');
        }

        $subject = $this->isForChild
            ? __(':child\'s Reservation Confirmed', ['child' => $this->childName])
            : __('Your Reservation is Confirmed');

        return new Envelope(
            to: $this->member->fallback_email,
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.reservation.confirmed',
        );
    }

    public function failed(?Exception $e = null): void
    {
        Log::error('Failed to send reservation confirmed mail', [
            'member_id' => $this->member->id,
            'activity_title' => $this->activityTitle,
            'error' => $e?->getMessage(),
        ]);
    }
}
