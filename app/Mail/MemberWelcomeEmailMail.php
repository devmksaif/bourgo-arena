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

class MemberWelcomeEmailMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Member $member,
        public string $temporaryPassword,
        public string $onboardingUrl,
        public string $expiresAt,
    ) {}

    public function envelope(): Envelope
    {
        if (blank($this->member->fallback_email)) {
            throw new Exception('Cannot send welcome email: member #'.$this->member->id.' has no fallback email.');
        }

        return new Envelope(
            to: $this->member->fallback_email,
            subject: __('Welcome to :app - complete your account setup', ['app' => config('app.name')]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.member.welcome',
        );
    }

    public function failed(?Exception $e = null): void
    {
        Log::error('Failed to send welcome email', [
            'member_id' => $this->member->id,
            'error' => $e?->getMessage(),
        ]);
    }
}
