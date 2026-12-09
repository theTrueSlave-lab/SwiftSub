<?php

namespace App\Services\ApiV2;

use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Sandbox simulator for API v2 — lets developers test webhook handling
 * end-to-end without touching real VendorRouterService or spending provider balance.
 * 
 * Triggered when ApiKey is_sandbox = true (ss_test_… keys).
 * 
 * Supports scenarios via header or query:
 *   X-Simulate-Scenario: success | ineligible | insufficient_balance | failure
 *   ?simulate=success (fallback)
 * 
 * Returns fake transaction response shaped like real VendorRouterService.
 */
class SandboxSimulator
{
    public const SCENARIOS = ['success', 'ineligible', 'insufficient_balance', 'failure'];

    /**
     * Simulate a purchase — returns same shape as VendorRouterService::execute()
     * 
     * @param array $requestData Validated purchase data
     * @return array{successful: bool, payload: array, outcome: string}
     */
    public function simulate(array $requestData, ?Service $service = null, ?string $scenario = null): array
    {
        $scenario = $this->normalizeScenario($scenario ?? $requestData['simulate'] ?? $requestData['scenario'] ?? 'success');

        return match ($scenario) {
            'success' => $this->simulateSuccess($requestData, $service),
            'ineligible' => $this->simulateIneligible($requestData, $service),
            'insufficient_balance' => $this->simulateInsufficientBalance($requestData, $service),
            'failure' => $this->simulateFailure($requestData, $service),
            default => $this->simulateSuccess($requestData, $service),
        };
    }

    protected function simulateSuccess(array $requestData, ?Service $service): array
    {
        return [
            'successful' => true,
            'outcome' => 'successful',
            'payload' => [
                'status' => 'success',
                'message' => ($service->category ?? 'service').' purchase successful (sandbox)',
                'external_reference' => 'SND-'.strtoupper(Str::random(10)),
                'sandbox' => true,
                'scenario' => 'success',
                'request' => [
                    'service_id' => $requestData['service_id'] ?? null,
                    'amount' => $requestData['amount'] ?? ($service->selling_price ?? 0),
                    'recipient' => $requestData['phone'] ?? $requestData['meter_number'] ?? $requestData['iuc_number'] ?? null,
                ],
                'routing' => [
                    'provider' => 'sandbox-simulator',
                    'vendor_cost' => 0,
                ],
            ],
        ];
    }

    protected function simulateIneligible(array $requestData, ?Service $service): array
    {
        return [
            'successful' => false,
            'outcome' => 'ineligible_line',
            'payload' => [
                'status' => 'failed',
                'message' => 'Number not eligible for selected plan (sandbox simulation)',
                'error' => 'Recipient line is not eligible for '.$service->name ?? 'this plan',
                'error_code' => 'INELIGIBLE_LINE',
                'sandbox' => true,
                'scenario' => 'ineligible',
                'auto_reversed' => true,
            ],
        ];
    }

    protected function simulateInsufficientBalance(array $requestData, ?Service $service): array
    {
        return [
            'successful' => false,
            'outcome' => 'insufficient_provider_balance',
            'payload' => [
                'status' => 'failed',
                'message' => 'Insufficient balance in provider wallet (sandbox simulation)',
                'error' => ' insufficient balance  ₦0.0 ',
                'error_code' => 'INSUFFICIENT_PROVIDER_BALANCE',
                'driver' => 'sandbox-simulator',
                'sandbox' => true,
                'scenario' => 'insufficient_balance',
                'auto_reversed' => true,
            ],
        ];
    }

    protected function simulateFailure(array $requestData, ?Service $service): array
    {
        return [
            'successful' => false,
            'outcome' => 'failed',
            'payload' => [
                'status' => 'failed',
                'message' => 'Vendor could not fulfil request (sandbox simulation)',
                'error' => 'Simulated vendor failure — timeout',
                'error_code' => 'VENDOR_DECLINED',
                'sandbox' => true,
                'scenario' => 'failure',
                'auto_reversed' => true,
            ],
        ];
    }

    public function normalizeScenario(?string $scenario): string
    {
        $scenario = strtolower(trim((string) $scenario));

        // Aliases
        $map = [
            'ok' => 'success',
            'successful' => 'success',
            'ineligible_line' => 'ineligible',
            'ineligible_line_number' => 'ineligible',
            'insufficient' => 'insufficient_balance',
            'insufficient_balance' => 'insufficient_balance',
            'low_balance' => 'insufficient_balance',
            'balance_low' => 'insufficient_balance',
            'error' => 'failure',
            'failed' => 'failure',
        ];

        $scenario = $map[$scenario] ?? $scenario;

        return in_array($scenario, self::SCENARIOS, true) ? $scenario : 'success';
    }

    /**
     * Create a fake transaction for sandbox mode (does NOT touch wallet).
     */
    public function createSandboxTransaction(User $user, Service $service, array $recipient, float $amount, string $outcome, ?string $idempotencyKey = null): Transaction
    {
        $reference = 'SND-'.strtoupper(Str::random(10));

        return Transaction::create([
            'user_id' => $user->id,
            'reference' => $reference,
            'idempotency_key' => $idempotencyKey,
            'service_type' => $service->category,
            'amount' => $amount,
            'fee' => '0.00',
            'discount' => '0.00',
            'total_debited' => '0.00', // sandbox doesn't debit
            'status' => $outcome === 'successful' ? Transaction::STATUS_SUCCESSFUL : Transaction::STATUS_REFUNDED,
            'recipient_details' => array_merge($recipient, ['service_name' => $service->name, 'sandbox' => true, 'scenario' => $outcome]),
            'vendor_response_payload' => ['sandbox' => true, 'scenario' => $outcome],
            'ip_address' => request()->ip(),
        ]);
    }
}
