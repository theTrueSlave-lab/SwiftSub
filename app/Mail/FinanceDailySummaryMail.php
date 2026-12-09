<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FinanceDailySummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly array $summary,
        public readonly array $alerts = []
    ) {}

    public function envelope(): Envelope
    {
        $date = $this->summary['from']->format('Y-m-d');
        return new Envelope(
            subject: "SwiftSub Finance Daily Summary - {$date} - Revenue ₦".number_format($this->summary['revenue'],2)." Profit ₦".number_format($this->summary['net_profit'],2),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.finance-daily',
            with: [
                'summary' => $this->summary,
                'alerts' => $this->alerts,
            ]
        );
    }
}
