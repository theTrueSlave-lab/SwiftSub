<?php

namespace App\Console\Commands;

use App\Mail\FinanceDailySummaryMail;
use App\Models\ReconciliationIssue;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\Finance\FinanceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class FinanceDailySummaryCommand extends Command
{
    protected $signature = 'finance:daily-summary {--email= : Override admin email}';
    protected $description = 'Send daily finance summary email to admin + alert on spikes, negative balances, large refunds';

    public function handle(FinanceService $finance): int
    {
        $from = now()->subDay()->startOfDay();
        $to = now()->subDay()->endOfDay();

        // If run in morning, show yesterday; if run anytime, show today so far? We'll show yesterday for daily summary
        // But also support today if --today option? For now yesterday + today combined for safety
        // Actually spec says daily summary — use yesterday
        $summary = $finance->summary($from, $to);

        $alerts = [];

        // Negative balances
        $negative = Wallet::where('main_balance', '<', 0)->count();
        if ($negative > 0) {
            $alerts[] = ['type' => 'negative_balance', 'message' => "{$negative} wallets with negative balance", 'amount' => 0];
        }

        // Failed spike last 24h
        $failed24h = Transaction::where('status', 'failed')->where('created_at', '>=', $from)->count();
        if ($failed24h > 50) {
            $alerts[] = ['type' => 'failed_spike', 'message' => "{$failed24h} failed transactions in last 24h", 'amount' => $failed24h];
        }

        // Large refunds
        $largeRefunds = Transaction::where('status', 'refunded')->where('created_at', '>=', $from)->where('total_debited', '>=', 5000)->sum('total_debited');
        if ($largeRefunds > 0) {
            $alerts[] = ['type' => 'large_refund', 'message' => "Large refunds total ₦".number_format($largeRefunds,2), 'amount' => $largeRefunds];
        }

        // Open reconciliation issues
        $openIssues = ReconciliationIssue::open()->count();
        if ($openIssues > 0) {
            $alerts[] = ['type' => 'reconciliation', 'message' => "{$openIssues} open reconciliation issues", 'amount' => $openIssues];
        }

        // Low vendor balances
        try {
            $providers = \App\Models\ApiProvider::where('is_active', true)->get();
            $live = app(\App\Services\ProviderLiveBalanceService::class);
            $balances = $live->getAllLiveBalances($providers);
            $lowThreshold = (float) (\App\Models\Setting::where('key', 'vendor_low_balance_threshold')->value('value') ?? 2000);
            $lowCount = collect($balances)->filter(fn($b) => $b !== null && $b < $lowThreshold)->count();
            if ($lowCount > 0) {
                $alerts[] = ['type' => 'low_vendor', 'message' => "{$lowCount} vendors below ₦".number_format($lowThreshold,2), 'amount' => $lowCount];
            }
        } catch (\Throwable $e) {
            // ignore
        }

        $email = $this->option('email') ?? config('swiftsub.admin_email') ?? env('ADMIN_EMAIL') ?? config('mail.from.address');

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("No valid admin email configured");
            return 1;
        }

        try {
            Mail::to($email)->send(new FinanceDailySummaryMail($summary, $alerts));
            $this->info("Daily summary sent to {$email}");
            Log::info("Finance daily summary sent", ['email' => $email, 'summary' => $summary, 'alerts' => $alerts]);
        } catch (\Throwable $e) {
            $this->error("Failed to send email: ".$e->getMessage());
            Log::error("Finance daily summary failed: ".$e->getMessage());
            return 1;
        }

        return 0;
    }
}
