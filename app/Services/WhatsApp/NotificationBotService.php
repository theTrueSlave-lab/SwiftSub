<?php

namespace App\Services\WhatsApp;

use App\Models\Transaction;
use App\Models\Service;
use Illuminate\Support\Facades\Log;

class NotificationBotService
{
    public const OUTCOME_SUCCESS = 'successful';
    public const OUTCOME_INELIGIBLE = 'ineligible_line';
    public const OUTCOME_INSUFFICIENT_BALANCE = 'insufficient_provider_balance';
    public const OUTCOME_FAILED = 'failed';

    public function __construct(
        protected readonly WhatsAppNotifier $whatsapp,
    ) {}

    public function handle(Transaction $transaction, array $vendorPayload, ?Service $service = null): void
    {
        try {
            $outcome = $this->classify($transaction, $vendorPayload);

            Log::info('NotificationBot classified transaction', [
                'ref' => $transaction->reference,
                'outcome' => $outcome,
                'status' => $transaction->status,
            ]);

            $this->notifyCustomer($transaction, $vendorPayload, $outcome, $service);

            if ($outcome === self::OUTCOME_INSUFFICIENT_BALANCE) {
                $this->alertAdminInsufficientBalance($transaction, $vendorPayload);
            } elseif ($outcome === self::OUTCOME_FAILED) {
                // Redacted: raw vendor payloads can contain exam PINs/tokens.
                $error = $vendorPayload['vendor_error'] ?? $vendorPayload['error'] ?? $vendorPayload['message'] ?? 'unknown';
                if (is_array($error)) {
                    $error = json_encode($error);
                }
                Log::error('Transaction failed', [
                    'ref' => $transaction->reference,
                    'user_id' => $transaction->user_id,
                    'service_type' => $transaction->service_type,
                    'error' => $this->redactForLog((string) $error),
                ]);
            }

            if (config('swiftsub.webhooks.enabled', true) && $transaction->user) {
                try {
                    app(\App\Services\ApiV2\WebhookDispatcher::class)->dispatch($transaction, $outcome, $vendorPayload);
                } catch (\Throwable $e) {
                    Log::error('Webhook dispatch failed: '.$e->getMessage(), ['ref' => $transaction->reference]);
                }
            }

        } catch (\Throwable $e) {
            Log::error('NotificationBotService failed: '.$e->getMessage(), [
                'ref' => $transaction->reference ?? 'unknown',
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    public function handleDeposit(Transaction $transaction): void
    {
        try {
            $user = $transaction->user;
            if (!$user) return;

            $phone = $user->phone;
            $amount = number_format((float) $transaction->amount, 2);

            $message = "SwiftSub: Your wallet has been credited with NGN {$amount}. Ref: {$transaction->reference}. New balance: NGN ".number_format((float) $user->wallet->main_balance, 2).". Start buying data, airtime & bills now!";

            if (config('swiftsub.notifications.deposit_whatsapp', true)) {
                dispatch(new \App\Jobs\SendCustomerWhatsAppJob($phone, $message));
            }

            Log::info('Deposit notification queued', ['ref' => $transaction->reference, 'user' => $user->id]);

        } catch (\Throwable $e) {
            Log::error('Deposit notification failed: '.$e->getMessage());
        }
    }

    public function classify(Transaction $transaction, array $payload): string
    {
        if ($transaction->status === Transaction::STATUS_SUCCESSFUL) {
            return self::OUTCOME_SUCCESS;
        }

        $searchable = $this->flattenPayload($payload);

        if ($this->containsInsufficientBalance($searchable)) {
            return self::OUTCOME_INSUFFICIENT_BALANCE;
        }

        if ($this->containsIneligible($searchable)) {
            return self::OUTCOME_INELIGIBLE;
        }

        return self::OUTCOME_FAILED;
    }

    protected function flattenPayload(array $payload): string
    {
        $parts = [];
        $parts[] = json_encode($payload);

        if (isset($payload['attempts']) && is_array($payload['attempts'])) {
            $parts[] = json_encode($payload['attempts']);
        }
        if (isset($payload['routing']['failed_over_from'])) {
            $parts[] = json_encode($payload['routing']['failed_over_from']);
        }

        $parts[] = $payload['error'] ?? '';
        $parts[] = $payload['message'] ?? '';
        $parts[] = is_array($payload['error'] ?? null) ? json_encode($payload['error']) : '';

        return strtolower(implode(' ', $parts));
    }

    /** Mask PIN-like digit runs and token-ish values before logging/notifying. */
    protected function redactForLog(string $text): string
    {
        $text = preg_replace('/\b\d{10,16}\b/', '[REDACTED]', $text) ?? $text;
        $text = preg_replace('/\b(sk|pk|whsec|Bearer|Token)[_:\s-]*[A-Za-z0-9._-]{8,}/i', '$1 [REDACTED]', $text) ?? $text;

        return mb_substr($text, 0, 300);
    }

    protected function containsInsufficientBalance(string $haystack): bool
    {
        $needles = [
            'insufficient balance',
            'insufficient funds',
            'low balance',
            'balance low',
            'wallet balance low',
            'insufficient wallet',
            'balance is low',
            'not enough balance',
            'balance not sufficient',
            'insufficient vendor',
            'provider balance',
            'wallet is low',
            'balance too low',
            'insufficient',
        ];

        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                if ($needle === 'insufficient') {
                    if (str_contains($haystack, 'balance') || str_contains($haystack, 'wallet') || str_contains($haystack, 'fund')) {
                        return true;
                    }
                    continue;
                }
                return true;
            }
        }

        if (str_contains($haystack, 'insufficient') && str_contains($haystack, '0.0')) {
            return true;
        }

        if (str_contains($haystack, 'error') && str_contains($haystack, 'balance') && str_contains($haystack, '0')) {
            if (preg_match('/balance.*0\.0|0\.0.*balance/i', $haystack)) {
                return true;
            }
        }

        return false;
    }

    protected function containsIneligible(string $haystack): bool
    {
        $needles = [
            'ineligible',
            'not eligible',
            'not eligible for',
            'not allowed',
            'invalid number',
            'invalid phone',
            'barred',
            'not valid for',
            'plan not available',
            'not available for',
            'does not match',
            'wrong network',
            'number not eligible',
            'line not eligible',
            'recipient not eligible',
            'not compatible',
            'cannot be processed',
            'not permitted for',
            'blocked number',
            'suspended',
            'plan mismatch',
        ];

        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    protected function notifyCustomer(Transaction $tx, array $payload, string $outcome, ?Service $service = null): void
    {
        $user = $tx->user;
        if (!$user) {
            Log::warning('No user for notification', ['tx_id' => $tx->id]);
            return;
        }

        // 1. Email receipt — RE-ENABLED with queue and error handling (never breaks transaction)
        try {
            if (!empty($user->email) && filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                $failureReason = $outcome !== self::OUTCOME_SUCCESS ? $this->extractFailureReasonForEmail($payload, $outcome) : null;
                
                \Illuminate\Support\Facades\Mail::to($user->email)->queue(new \App\Mail\TransactionReceiptMail(
                    user: $user,
                    tx: $tx,
                    failureReason: $failureReason
                ));
                Log::info('Receipt email queued', ['ref' => $tx->reference, 'email' => $user->email]);
            } else {
                Log::info('Receipt email skipped - no valid user email', ['ref' => $tx->reference]);
            }
        } catch (\Throwable $e) {
            Log::error('Receipt email failed: '.$e->getMessage(), ['ref' => $tx->reference]);
        }

        // 2. WhatsApp notification — queued
        if (!config('swiftsub.notifications.customer_whatsapp', true)) {
            return;
        }

        if (empty($user->phone)) {
            Log::warning('No phone for customer WhatsApp notification', ['user_id' => $tx->user_id]);
            return;
        }

        $phone = $user->phone;
        $amount = number_format((float) $tx->amount, 2);
        $ref = $tx->reference;
        $serviceName = $service->name ?? $tx->recipient_details['service_name'] ?? ucfirst($tx->service_type);
        $network = $service->network_or_provider ?? $tx->recipient_details['network'] ?? $tx->recipient_details['provider'] ?? $tx->recipient_details['disco'] ?? '';

        $message = match ($outcome) {
            self::OUTCOME_SUCCESS => $this->successTemplate($tx, $amount, $serviceName, $network, $ref),
            self::OUTCOME_INELIGIBLE => $this->ineligibleTemplate($tx, $amount, $serviceName, $network, $ref, $payload),
            self::OUTCOME_INSUFFICIENT_BALANCE => $this->processingDelayTemplate($tx, $amount, $serviceName, $ref),
            default => $this->failureTemplate($tx, $amount, $serviceName, $ref),
        };

        dispatch(new \App\Jobs\SendCustomerWhatsAppJob($phone, $message, $tx->id, $outcome));

        if (config('swiftsub.whatsapp.llm_enabled', false) && config('swiftsub.whatsapp.llm_api_key')) {
            dispatch(new \App\Jobs\GenerateFriendlyMessageJob($phone, $message, $tx->id, $outcome))
                ->delay(now()->addSeconds(5));
        }
    }

    protected function extractFailureReasonForEmail(array $payload, string $outcome): string
    {
        if ($outcome === self::OUTCOME_INSUFFICIENT_BALANCE) {
            return 'Service temporarily unavailable - processing delay. Your wallet has been auto-refunded. Please try again in a few minutes.';
        }

        $candidates = [
            $payload['error'] ?? null,
            $payload['message'] ?? null,
            $payload['data']['message'] ?? null,
            $payload['response']['message'] ?? null,
        ];

        foreach ($candidates as $c) {
            if (is_string($c) && strlen(trim($c)) > 5 && strlen($c) < 400) {
                $lower = strtolower($c);
                if (str_contains($lower, 'insufficient') && str_contains($lower, 'balance')) {
                    return 'Service temporarily unavailable - processing delay. Auto-refunded.';
                }
                return trim($c);
            }
        }

        return match($outcome) {
            self::OUTCOME_INELIGIBLE => 'Number not eligible for selected plan/network. Please verify number and try again. Wallet auto-refunded.',
            default => 'Vendor could not fulfil this purchase. Your wallet has been auto-refunded.',
        };
    }

    protected function successTemplate(Transaction $tx, string $amount, string $serviceName, string $network, string $ref): string
    {
        $recipient = $tx->recipient_details['phone'] ?? $tx->recipient_details['meter_number'] ?? $tx->recipient_details['iuc'] ?? '';
        $extra = $recipient ? " to {$recipient}" : '';
        $networkPart = $network ? " ({$network})" : '';

        return "SwiftSub: {$serviceName}{$networkPart} of NGN {$amount}{$extra} successful! Ref: {$ref}. Thanks for using SwiftSub. Need help? Reply here.";
    }

    protected function ineligibleTemplate(Transaction $tx, string $amount, string $serviceName, string $network, string $ref, array $payload): string
    {
        $phone = $tx->recipient_details['phone'] ?? '';
        $reason = $this->extractIneligibleReason($payload);
        $reasonPart = $reason ? " Reason: {$reason}." : '';

        return "SwiftSub: Your {$serviceName} purchase for ".($phone ? $phone.' ' : '')."could not be completed - number not eligible for selected plan.{$reasonPart} Ref: {$ref}. Your wallet was NOT debited (auto-refunded). Please check number/network and try again.";
    }

    protected function processingDelayTemplate(Transaction $tx, string $amount, string $serviceName, string $ref): string
    {
        return "SwiftSub: Your {$serviceName} purchase of NGN {$amount} is experiencing a processing delay. Ref: {$ref}. Your wallet has been auto-refunded. Please try again in a few minutes or contact support if it persists.";
    }

    protected function failureTemplate(Transaction $tx, string $amount, string $serviceName, string $ref): string
    {
        return "SwiftSub: Your {$serviceName} purchase of NGN {$amount} could not be completed. Ref: {$ref}. Your wallet has been fully refunded. Please try again or contact support with your reference.";
    }

    protected function extractIneligibleReason(array $payload): string
    {
        $candidates = [
            $payload['message'] ?? null,
            $payload['error'] ?? null,
            $payload['data']['message'] ?? null,
        ];

        foreach ($candidates as $cand) {
            if (is_string($cand) && strlen($cand) > 5 && strlen($cand) < 200) {
                $lower = strtolower($cand);
                if (str_contains($lower, 'balance') || str_contains($lower, 'wallet')) {
                    continue;
                }
                return $cand;
            }
        }

        return 'Number not eligible for this plan/network';
    }

    protected function alertAdminInsufficientBalance(Transaction $tx, array $payload): void
    {
        $service = $tx->service_type;
        $amount = number_format((float) $tx->amount, 2);
        $ref = $tx->reference;
        $provider = $payload['driver'] ?? $payload['provider'] ?? $payload['routing']['provider'] ?? 'unknown';
        $attempts = $payload['attempts'] ?? [];

        $error = $payload['vendor_error'] ?? $payload['error'] ?? 'unknown';
        if (is_array($error)) {
            $error = json_encode($error);
        }

        $message = "ADMIN ALERT - Insufficient Provider Balance\n".
            "Ref: {$ref}\n".
            "Service: {$service} NGN {$amount}\n".
            "Provider: {$provider}\n".
            "User: {$tx->user_id}\n".
            "Error: ".$this->redactForLog((string) $error)."\n".
            "Time: ".now()->toDateTimeString()."\n".
            "Action: Fund provider wallet ASAP! Customer saw generic delay message.";

        $this->whatsapp->sendToAdmin($message);

        Log::critical('Insufficient provider balance - admin alerted', [
            'ref' => $ref,
            'provider' => $provider,
            'payload' => $payload,
            'attempts' => $attempts,
        ]);
    }
}
