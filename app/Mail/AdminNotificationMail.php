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

class AdminNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Member $member,
        public string $subjectText,
        public string $body,
    ) {
        $this->onQueue('emails');
    }

    public function envelope(): Envelope
    {
        if (blank($this->member->fallback_email)) {
            throw new Exception('Cannot send admin notification: member #'.$this->member->id.' has no fallback email.');
        }

        return new Envelope(
            to: $this->member->fallback_email,
            subject: $this->subjectText,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.admin.admin-notification',
            with: [
                'member' => $this->member,
                'subjectText' => $this->subjectText,
                'body' => $this->body,
            ],
        );
    }

    public function failed(?Exception $e = null): void
    {
        Log::error('Failed to send admin notification mail', [
            'member_id' => $this->member->id,
            'subject' => $this->subjectText,
            'error' => $e?->getMessage(),
        ]);
    }
}
