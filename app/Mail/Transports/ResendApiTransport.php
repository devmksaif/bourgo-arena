<?php

namespace App\Mail\Transports;

use Exception;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

class ResendApiTransport extends AbstractTransport
{
    public function __construct(
        protected string $apiKey,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $envelope = $message->getEnvelope();

        $headers = [];
        $headersToBypass = ['from', 'to', 'cc', 'bcc', 'reply-to', 'sender', 'subject', 'content-type'];

        foreach ($email->getHeaders()->all() as $name => $header) {
            if (in_array($name, $headersToBypass, true)) {
                continue;
            }
            $headers[$header->getName()] = $header->getBodyAsString();
        }

        $payload = [
            'from' => $envelope->getSender()->toString(),
            'to' => $this->stringifyAddresses($this->getRecipients($email, $envelope)),
            'subject' => $email->getSubject(),
            'html' => $email->getHtmlBody(),
            'text' => $email->getTextBody(),
        ];

        if (! empty($headers)) {
            $payload['headers'] = $headers;
        }

        $cc = $email->getCc();
        if ($cc !== []) {
            $payload['cc'] = $this->stringifyAddresses($cc);
        }

        $bcc = $email->getBcc();
        if ($bcc !== []) {
            $payload['bcc'] = $this->stringifyAddresses($bcc);
        }

        $replyTo = $email->getReplyTo();
        if ($replyTo !== []) {
            $payload['reply_to'] = $this->stringifyAddresses($replyTo);
        }

        $attachments = $this->buildAttachments($email);
        if ($attachments !== []) {
            $payload['attachments'] = $attachments;
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(30)
                ->retry(2, 100)
                ->post('https://api.resend.com/emails', $payload)
                ->throw();

            $result = $response->json();

            if (isset($result['id'])) {
                $email->getHeaders()->addHeader('X-Resend-Email-ID', $result['id']);
            }
        } catch (Exception $e) {
            throw new TransportException(
                sprintf('Request to Resend API failed: %s', $e->getMessage()),
                is_int($e->getCode()) ? $e->getCode() : 0,
                $e,
            );
        }
    }

    protected function getRecipients(Email $email, Envelope $envelope): array
    {
        return array_filter($envelope->getRecipients(), fn (Address $address) => ! in_array($address, array_merge($email->getCc(), $email->getBcc()), true));
    }

    protected function stringifyAddresses(array $addresses): array
    {
        return array_map(fn (Address $address): string => $address->toString(), $addresses);
    }

    protected function buildAttachments(Email $email): array
    {
        if ($email->getAttachments() === []) {
            return [];
        }

        $attachments = [];
        foreach ($email->getAttachments() as $attachment) {
            $attachmentHeaders = $attachment->getPreparedHeaders();
            $contentType = $attachmentHeaders->get('Content-Type')?->getBody() ?? 'application/octet-stream';
            $dispositionHeader = $attachmentHeaders->getHeaderBody('Content-Disposition');
            $filename = $attachmentHeaders->getHeaderParameter('Content-Disposition', 'filename');

            $attachments[] = [
                'content_type' => $contentType,
                'content' => base64_encode($attachment->bodyToString()),
                'filename' => $filename ?? 'attachment',
                'disposition' => $dispositionHeader === 'inline' ? 'inline' : 'attachment',
            ];
        }

        return $attachments;
    }

    public function __toString(): string
    {
        return 'resend-api';
    }
}
