<?php

namespace App\Mail;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class BroadcastNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Notification $notification,
        public readonly User $user,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->notification->title;
        // Clean subject for deliverability
        $subject = preg_replace('/[^\x20-\x7E]/u', '', $subject);
        $subject = "SwiftSub - {$subject}";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.broadcast-notification',
            with: [
                'notification' => $this->notification,
                'user' => $this->user,
            ],
        );
    }
}
