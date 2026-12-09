<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class AdminAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $subjectLine,
        public readonly string $alertMessage,
        public readonly array $context = [],
    ) {}

    public function envelope(): Envelope
    {
        // Strip emojis and spam-trigger words from subject for Gmail deliverability
        $cleanSubject = preg_replace('/[^\x20-\x7E]/u', '', $this->subjectLine); // remove non-ascii
        $cleanSubject = trim($cleanSubject);
        if ($cleanSubject === '') $cleanSubject = 'SwiftSub Admin Alert';

        return new Envelope(
            subject: $cleanSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.admin-alert',
            with: [
                'alertMessage' => $this->alertMessage,
                'context' => $this->context,
            ],
        );
    }
}
