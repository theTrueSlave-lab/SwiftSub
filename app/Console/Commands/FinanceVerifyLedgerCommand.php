<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Finance\LedgerService;
use Illuminate\Console\Command;

class FinanceVerifyLedgerCommand extends Command
{
    protected $signature = 'finance:verify-ledger {--user= : Check specific user ID} {--fix : Attempt to fix mismatches by creating adjustment entries (use with caution)}';
    protected $description = 'Verify that ledger balance equals wallet balance for every user';

    public function handle(LedgerService $ledger): int
    {
        $userId = $this->option('user');

        $query = User::with('wallet');
        if ($userId) {
            $query->where('id', $userId);
        }

        $mismatches = 0;
        $checked = 0;

        $query->chunkById(200, function ($users) use ($ledger, &$mismatches, &$checked) {
            foreach ($users as $user) {
                if (!$user->wallet) continue;
                $checked++;
                $result = $ledger->verifyUserBalance($user);
                if (!$result['ok']) {
                    $mismatches++;
                    $this->error("Mismatch user #{$user->id} {$user->email}: ledger ₦{$result['ledger_balance']} vs wallet ₦{$result['wallet_balance']} diff ₦{$result['diff']} (credits ₦{$result['credits']} debits ₦{$result['debits']})");
                } else {
                    $this->line("OK user #{$user->id}: ₦{$result['wallet_balance']}");
                }
            }
        });

        $this->info("Checked {$checked} users, mismatches: {$mismatches}");

        if ($mismatches > 0) {
            $this->warn("Run with --fix to auto-create adjustment entries? (Not implemented for safety — manual review required)");
        }

        return $mismatches > 0 ? 1 : 0;
    }
}
