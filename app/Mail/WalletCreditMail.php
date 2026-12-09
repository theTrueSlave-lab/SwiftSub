<?php

namespace App\Mail;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class WalletCreditMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly Transaction $tx,
        public readonly float $grossAmount = 0,
        public readonly float $fee = 0,
        public readonly float $netAmount = 0,
        public readonly string $channel = 'transfer',
    ) {}

    public function envelope(): Envelope
    {
        $amount = number_format($this->netAmount ?: (float) $this->tx->amount, 2);
        $subject = "SwiftSub - Wallet Credited NGN {$amount} - {$this->tx->reference}";
        $subject = preg_replace('/[^\x20-\x7E]/u', '', $subject);

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $meta = $this->tx->recipient_details ?? [];
        $gross = $this->grossAmount ?: (float) ($meta['gross_amount'] ?? $meta['amount'] ?? $this->tx->amount);
        $fee = $this->fee ?: (float) ($meta['fee'] ?? $meta['gateway_fee'] ?? $meta['gateway_fee_amount'] ?? $this->tx->gateway_fee_amount ?? 0);
        $net = $this->netAmount ?: (float) $this->tx->amount;
        
        // If fee was deducted from user, gross = net + fee, else net = gross
        $deductFee = $meta['deduct_fee_from_user'] ?? true;
        
        // For admin adjustment, no fee
        $isAdjustment = $this->tx->service_type === 'adjustment' || str_contains(strtolower($this->tx->reference), 'admin');
        if ($isAdjustment) {
            $gross = $net;
            $fee = 0;
        }

        return new Content(
            markdown: 'emails.wallet-credit',
            with: [
                'tx' => $this->tx,
                'user' => $this->user,
                'grossAmount' => $gross,
                'fee' => $fee,
                'netAmount' => $net,
                'channel' => $this->channel,
                'isAdjustment' => $isAdjustment,
                'deductFee' => $deductFee,
                'newBalance' => $this->user->wallet ? (float) $this->user->wallet->main_balance : null,
            ],
        );
    }
}
