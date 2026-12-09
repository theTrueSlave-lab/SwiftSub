<?php

namespace Tests\Feature;

use App\Models\LedgerEntry;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PendingTransactionCancellationService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendingTransactionCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_stale_pending_purchase_is_cancelled_refunded_and_notified(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
        $user->wallet->forceFill(['main_balance' => '1000.00'])->save();

        $transaction = app(WalletService::class)->debitForPurchase(
            $user, 'data', 250.00, 0, 0, ['network' => 'mtn', 'phone' => '08000000000']
        );
        $transaction->forceFill(['created_at' => now()->subMinutes(16)])->saveQuietly();

        $stats = app(PendingTransactionCancellationService::class)->cancelStale();

        $this->assertSame(1, $stats['cancelled']);
        $this->assertSame(Transaction::STATUS_REFUNDED, $transaction->fresh()->status);
        $this->assertSame('1000.00', $user->wallet->fresh()->main_balance);
        $this->assertDatabaseHas('ledger_entries', [
            'transaction_id' => $transaction->id,
            'type' => LedgerEntry::TYPE_CREDIT,
            'category' => LedgerEntry::CATEGORY_REFUND,
        ]);
        $this->assertDatabaseHas('notifications', [
            'target_user_id' => $user->id,
            'audience' => 'specific_user',
            'type' => 'warning',
        ]);
    }

    public function test_stale_processing_transaction_is_escalated_not_refunded(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
        $user->wallet->forceFill(['main_balance' => '1000.00'])->save();

        $transaction = app(WalletService::class)->debitForPurchase($user, 'data', 250.00, 0, 0, []);
        $transaction->forceFill([
            'status' => Transaction::STATUS_PROCESSING,
            'created_at' => now()->subMinutes(16),
        ])->saveQuietly();

        $stats = app(PendingTransactionCancellationService::class)->cancelStale();

        // Indeterminate outcome: never blind-refund, escalate instead.
        $this->assertSame(0, $stats['cancelled']);
        $this->assertSame(1, $stats['escalated']);
        $this->assertSame(Transaction::STATUS_PROCESSING, $transaction->fresh()->status);
        $this->assertSame('750.00', $user->wallet->fresh()->main_balance);
        $this->assertDatabaseHas('reconciliation_issues', [
            'transaction_id' => $transaction->id,
            'type' => 'debited_vendor_failed',
            'status' => 'open',
        ]);
        $this->assertSame(0, LedgerEntry::where('transaction_id', $transaction->id)
            ->where('type', LedgerEntry::TYPE_CREDIT)->count());
    }

    public function test_recent_pending_and_successful_transactions_are_not_touched(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
        $user->wallet->forceFill(['main_balance' => '1000.00'])->save();

        $recent = app(WalletService::class)->debitForPurchase($user, 'data', 100, 0, 0, []);
        $old = app(WalletService::class)->debitForPurchase($user, 'airtime', 100, 0, 0, []);
        $old->forceFill(['created_at' => now()->subMinutes(16)])->saveQuietly();
        app(WalletService::class)->markSuccessful($old, ['reference' => 'provider-ok']);

        app(PendingTransactionCancellationService::class)->cancelStale();

        $this->assertSame(Transaction::STATUS_PENDING, $recent->fresh()->status);
        $this->assertSame(Transaction::STATUS_SUCCESSFUL, $old->fresh()->status);
    }
}
