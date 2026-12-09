<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\VirtualAccount;
use Illuminate\Console\Command;

use function Laravel\Prompts\{text, note};

/**
 * Replays a signed PaymentPoint transfer webhook against the local
 * endpoint — lets you watch the full deposit → wallet credit → ledger
 * pipeline (and its idempotency) without live keys.
 *
 * Usage:
 *   php artisan paymentpoint:simulate-deposit demo@swiftsub.ng 5000
 *   php artisan paymentpoint:simulate-deposit demo@swiftsub.ng 5000 --reuse  # replay same reference
 */
class SimulatePaymentPointDeposit extends Command
{
    protected $signature = 'paymentpoint:simulate-deposit
                            {user? : User email}
                            {amount=5000 : Deposit amount in Naira}
                            {--reference= : Force a specific gateway reference}
                            {--insecure : Send WITHOUT a valid signature (expect 401)}';

    protected $description = 'Simulate a signed PaymentPoint bank-transfer webhook hitting /webhook/paymentpoint';

    public function handle(): int
    {
        $email = $this->argument('user') ?? text('User email', default: 'demo@swiftsub.ng');
        $user  = User::where('email', $email)->first();

        if (! $user) {
            $this->error("User [{$email}] not found.");

            return self::FAILURE;
        }

        $account = VirtualAccount::where('user_id', $user->id)
            ->where('provider', 'paymentpoint')
            ->latest()
            ->first();

        if (! $account) {
            $this->error('User has no PaymentPoint virtual account yet.');

            return self::FAILURE;
        }

        $amount    = (float) $this->argument('amount');
        $reference = $this->option('reference') ?? 'PP-TRF-'.strtoupper(bin2hex(random_bytes(5)));

        $payload = [
            'event' => 'transfer.received',
            'data'  => [
                'reference'                => $reference,
                'amount'                   => $amount,
                'currency'                 => 'NGN',
                'destinationAccountNumber' => $account->account_number,
                'destinationBankName'      => $account->bank_name,
                'sourceBankName'           => 'GTBank',
                'sourceAccountName'        => 'JOHN DOE',
                'paidAt'                   => now()->toIso8601String(),
            ],
        ];

        $body    = json_encode($payload, JSON_THROW_ON_ERROR);
        $headers = $this->option('insecure')
            ? ['Content-Type: application/json', 'PaymentPoint-Signature: v1=deadbeef']
            : [
                'Content-Type: application/json',
                'PaymentPoint-Signature: t='.now()->timestamp.',v1='.hash_hmac('sha512', $body, (string) config('paymentpoint.webhook_secret')),
            ];

        note('POST /webhook/paymentpoint');
        note($body);

        [$status, $response] = $this->send($headers, $body);

        $this->info("HTTP {$status} — {$response}");
        $this->line('Wallet main balance: ₦'.$user->wallet->fresh()->main_balance);

        return $status === 200 ? self::SUCCESS : self::FAILURE;
    }

    /** @return array{0: int, 1: string} */
    private function send(array $headers, string $body): array
    {
        $url = rtrim(config('app.url'), '/').'/webhook/paymentpoint';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
        ]);
        $raw   = curl_exec($ch);
        $code  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [(int) $code, (string) $raw];
    }
}
