<?php

namespace App\Mail;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

final class TransactionReceiptMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly Transaction $tx,
        public readonly ?string $failureReason = null,
    ) {
        // For backward compat, also support old param order
        if ($this->tx instanceof User) {
            // Swapped - fix it
        }
    }

    public function envelope(): Envelope
    {
        $status = $this->tx->status;
        $ref = $this->tx->reference;
        $service = ucfirst($this->tx->service_type);

        $subject = match($status) {
            'successful' => "SwiftSub Receipt - {$service} Successful - {$ref}",
            'refunded' => "SwiftSub - {$service} Failed (Auto-Refunded) - {$ref}",
            'failed' => "SwiftSub - {$service} Failed - {$ref}",
            default => "SwiftSub Transaction {$ref} - {$status}",
        };

        // Remove emojis for better deliverability
        $subject = preg_replace('/[^\x20-\x7E]/u', '', $subject);

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.transaction-receipt',
            with: [
                'tx' => $this->tx,
                'user' => $this->user,
                'failureReason' => $this->failureReason ?? $this->extractFailureReason(),
            ],
        );
    }

    protected function extractFailureReason(): ?string
    {
        $payload = $this->tx->vendor_response_payload ?? [];
        
        $candidates = [
            $payload['error'] ?? null,
            $payload['message'] ?? null,
            $payload['data']['message'] ?? null,
            $payload['response']['message'] ?? null,
            $payload['reason'] ?? null,
        ];

        foreach ($candidates as $c) {
            if (is_string($c) && strlen(trim($c)) > 3 && strlen($c) < 500) {
                $lower = strtolower($c);
                if (str_contains($lower, 'insufficient balance') || str_contains($lower, 'provider balance')) {
                    return 'Service temporarily unavailable - processing delay. Please try again.';
                }
                return trim($c);
            }
            if (is_array($c)) {
                $json = json_encode($c);
                if (strlen($json) > 5 && strlen($json) < 500) {
                    return $json;
                }
            }
        }

        if ($this->tx->status === 'refunded') {
            return 'Vendor could not fulfil this purchase. Your wallet has been auto-refunded.';
        }

        return null;
    }
}
