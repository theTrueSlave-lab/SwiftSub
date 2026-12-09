<?php

namespace Tests\Feature;

use App\Models\LedgerEntry;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Finance\LedgerService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * H3: the wallet debit, the pending transaction row and the ledger→transaction
 * link must commit or roll back together. A failure while inserting the
 * transaction may never leave the user debited with nothing to show for it.
 */
class WalletDebitAtomicityTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::create([
            'name' => 'Atomic User',
            'email' => 'atomic@test.ng',
            'phone' => '08000000010',
            'password' => 'password123',
            'transaction_pin' => '1234',
            'is_active' => true,
        ]);
    }

    public function test_failed_transaction_insert_rolls_back_the_wallet_debit(): void
    {
        $user = $this->user();

        app(LedgerService::class)->credit(
            user: $user,
            reference: 'TEST-FUNDING-ATOMIC-1',
            amount: 10000,
            category: LedgerEntry::CATEGORY_FUNDING,
            description: 'test funding',
        );

        $this->assertSame('10000.00', $user->wallet->fresh()->main_balance);

        Transaction::creating(function (): void {
            throw new \RuntimeException('forced transaction insert failure');
        });

        $caught = null;
        try {
            app(WalletService::class)->debitForPurchase($user, 'data', 500, 0, 0, ['phone' => '08012345678']);
        } catch (\RuntimeException $e) {
            $caught = $e;
        }

        $this->assertNotNull($caught, 'the forced failure must propagate');
        $this->assertSame('forced transaction insert failure', $caught->getMessage());

        // Debit + its ledger entry were rolled back with the failed insert.
        $this->assertSame('10000.00', $user->wallet->fresh()->main_balance);
        $this->assertSame(0, Transaction::where('user_id', $user->id)->count());
        $this->assertSame(0, LedgerEntry::where('type', LedgerEntry::TYPE_DEBIT)->count());
        $this->assertSame(1, LedgerEntry::where('type', LedgerEntry::TYPE_CREDIT)->count());
    }
}
