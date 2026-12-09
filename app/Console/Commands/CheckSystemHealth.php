<?php

namespace App\Console\Commands;

use App\Services\ErrorTrackingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * System health heartbeat — runs every 5 minutes via scheduler.
 * Checks:
 *  1. Queue stall (jobs table depth + oldest age, failed_jobs count)
 *  2. Vendor down (N consecutive transaction failures per provider in last 15m)
 *  3. Payment webhook failures (recent Log entries / pending_deposits stuck)
 *  4. Webhook endpoints failing (consecutive_failures >= max)
 */
final class CheckSystemHealth extends Command
{
    protected $signature = 'system:health-check
                            {--queue-threshold=50 : Pending jobs threshold to alert}
                            {--vendor-threshold=5 : Failures per provider in 15m to alert}
                            {--payment-threshold=3 : Payment webhook failures to alert}';

    protected $description = 'Check queue depth, vendor health, payment webhooks, reseller webhooks — alert admin if failing';

    public function handle(ErrorTrackingService $tracker): int
    {
        $issues = 0;

        // 1. Queue stall
        try {
            $pending = DB::table('jobs')->count();
            $failed = DB::table('failed_jobs')->count();
            $oldest = DB::table('jobs')->min('created_at');
            $threshold = (int) $this->option('queue-threshold');

            $oldestAgeMinutes = null;
            if ($oldest) {
                $oldestAgeMinutes = now()->diffInMinutes(\Carbon\Carbon::parse($oldest));
            }

            // Alert if pending > threshold OR oldest job > 10 minutes old (worker not running)
            if ($pending > $threshold || ($oldestAgeMinutes !== null && $oldestAgeMinutes > 10)) {
                $tracker->reportQueueStall($pending, $failed, $oldest);
                $this->warn("Queue stall: pending={$pending} failed={$failed} oldest={$oldest} ({$oldestAgeMinutes}m)");
                $issues++;
            } else {
                $this->info("Queue OK: pending={$pending} failed={$failed}");
            }

            // Always warn if failed_jobs > 20
            if ($failed > 20) {
                Log::warning("system:health-check failed_jobs high: {$failed}");
            }
        } catch (\Throwable $e) {
            Log::error("health-check queue check failed: ".$e->getMessage());
        }

        // 2. Vendor down detection — last 15 minutes failures per provider
        try {
            $vendorThreshold = (int) $this->option('vendor-threshold');
            $since = now()->subMinutes(15);

            // Count failed transactions grouped by provider from recipient_details or vendor payload
            // We use transactions table: status=failed, created_at recent
            $failures = DB::table('transactions')
                ->where('status', 'failed')
                ->where('created_at', '>=', $since)
                ->get(['id', 'service_type', 'recipient_details', 'vendor_response']);

            $perProvider = [];
            foreach ($failures as $tx) {
                $details = is_string($tx->recipient_details) ? json_decode($tx->recipient_details, true) : $tx->recipient_details;
                $vendorResp = is_string($tx->vendor_response) ? json_decode($tx->vendor_response, true) : $tx->vendor_response;
                $provider = $vendorResp['driver'] ?? $vendorResp['provider'] ?? $details['network'] ?? $details['provider'] ?? $details['disco'] ?? $tx->service_type ?? 'unknown';
                $provider = strtolower((string) $provider);
                $perProvider[$provider] = ($perProvider[$provider] ?? 0) + 1;
            }

            foreach ($perProvider as $provider => $count) {
                if ($count >= $vendorThreshold) {
                    $tracker->reportVendorDown($provider, $count, 15);
                    $this->warn("Vendor down: {$provider} {$count} fails / 15m");
                    $issues++;
                }
            }

            if (empty($perProvider)) {
                $this->info("Vendors OK: no recent failures");
            }
        } catch (\Throwable $e) {
            Log::error("health-check vendor check failed: ".$e->getMessage());
        }

        // 3. Payment webhook failures — check recent logs + pending_deposits stuck?
        try {
            $paymentThreshold = (int) $this->option('payment-threshold');
            // Count pending_deposits older than 10 minutes that are still pending (webhook not credited)
            $stuckDeposits = DB::table('pending_deposits')
                ->where('status', 'pending')
                ->where('created_at', '<=', now()->subMinutes(10))
                ->count();

            if ($stuckDeposits >= $paymentThreshold) {
                $tracker->reportPaymentWebhookFailure('PaymentPoint/Monnify', $stuckDeposits, "{$stuckDeposits} pending_deposits stuck >10m — gateway webhooks may be failing");
                $this->warn("Payment webhooks: {$stuckDeposits} stuck deposits");
                $issues++;
            } else {
                $this->info("Payment webhooks OK: {$stuckDeposits} stuck");
            }
        } catch (\Throwable $e) {
            Log::error("health-check payment check failed: ".$e->getMessage());
        }

        // 4. Reseller webhook endpoints failing
        try {
            $max = config('swiftsub.webhooks.max_consecutive_failures', 3);
            $failing = DB::table('webhook_endpoints')
                ->where('consecutive_failures', '>=', $max)
                ->where('is_active', true)
                ->get(['user_id', 'url', 'consecutive_failures']);

            foreach ($failing as $ep) {
                $tracker->reportWebhookEndpointFailing((int) $ep->user_id, (string) $ep->url, (int) $ep->consecutive_failures);
                $this->warn("Webhook endpoint failing: user {$ep->user_id} {$ep->url} {$ep->consecutive_failures} fails");
                $issues++;
            }

            if ($failing->isEmpty()) {
                $this->info("Reseller webhooks OK");
            }
        } catch (\Throwable $e) {
            Log::error("health-check webhook endpoint check failed: ".$e->getMessage());
        }

        $this->info("Health check done — {$issues} issue(s) found");
        return $issues > 0 ? 1 : 0;
    }
}
