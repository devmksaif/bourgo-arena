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

class EventRegistrationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Member $member,
        public string $eventName,
        public string $status,
        public bool $isForChild = false,
        public string $childName = '',
        public ?string $eventDate = null,
    ) {}

    public function envelope(): Envelope
    {
        if (blank($this->member->fallback_email)) {
            throw new Exception('Cannot send event email: member #'.$this->member->id.' has no fallback email.');
        }

        $subject = $this->isForChild
            ? __(':child Registered for :event', ['child' => $this->childName, 'event' => $this->eventName])
            : __('You\'re Registered for :event', ['event' => $this->eventName]);

        if ($this->status === 'waitlisted') {
            $subject .= ' — '.__('Waitlisted');
        }

        return new Envelope(
            to: $this->member->fallback_email,
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.event.registration',
        );
    }

    public function failed(?Exception $e = null): void
    {
        Log::error('Failed to send event registration mail', [
            'member_id' => $this->member->id,
            'event_name' => $this->eventName,
            'error' => $e?->getMessage(),
        ]);
    }
}
