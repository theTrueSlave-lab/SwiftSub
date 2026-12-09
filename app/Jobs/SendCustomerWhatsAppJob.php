<?php

namespace App\Jobs;

use App\Models\Transaction;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Queued customer WhatsApp notification.
 * 
 * Runs via cron: * * * * * php artisan queue:work --stop-when-empty
 * (Truehost cPanel shared hosting — no persistent workers)
 * 
 * Tries 3 times with backoff. Failure never breaks transaction flow.
 */
class SendCustomerWhatsAppJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60; // seconds

    public function __construct(
        public readonly string $phone,
        public readonly string $message,
        public readonly ?int $transactionId = null,
        public readonly ?string $outcome = null,
    ) {}

    public function handle(WhatsAppNotifier $notifier): void
    {
        try {
            $success = $notifier->sendToCustomer($this->phone, $this->message);

            if ($this->transactionId) {
                $tx = Transaction::find($this->transactionId);
                if ($tx) {
                    $payload = $tx->vendor_response_payload ?? [];
                    $payload['notifications']['whatsapp_customer'] = [
                        'sent' => $success,
                        'outcome' => $this->outcome,
                        'at' => now()->toIso8601String(),
                    ];
                    $tx->forceFill(['vendor_response_payload' => $payload])->saveQuietly();
                }
            }

            if (!$success) {
                Log::warning('SendCustomerWhatsAppJob failed', [
                    'phone' => substr($this->phone, 0, 3).'***',
                    'tx' => $this->transactionId,
                ]);
                // Will retry if tries remain
                if ($this->attempts() < $this->tries) {
                    $this->release($this->backoff);
                }
            }

        } catch (\Throwable $e) {
            Log::error('SendCustomerWhatsAppJob exception: '.$e->getMessage(), [
                'tx' => $this->transactionId,
            ]);
            if ($this->attempts() < $this->tries) {
                $this->release($this->backoff * $this->attempts());
            }
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('SendCustomerWhatsAppJob permanently failed', [
            'phone' => substr($this->phone, 0, 3).'***',
            'tx' => $this->transactionId,
            'error' => $exception->getMessage(),
        ]);
    }
}
