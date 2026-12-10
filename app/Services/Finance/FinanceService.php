<?php

namespace App\Services\Finance;

use App\Models\Expense;
use App\Models\Setting;
use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FinanceService
{
    /**
     * Record gateway fee as expense when funding occurs.
     * Called automatically from WalletService if fee known.
     */
    public function recordGatewayFee(
        string $provider,
        float|string $amount,
        string $reference,
        ?int $transactionId = null,
        ?int $userId = null,
        ?array $meta = null,
    ): ?Expense {
        $kobo = Money::toKobo($amount);
        if ($kobo <= 0) {
            return null;
        }

        // Idempotency: same reference should not create duplicate expense.
        // The stored row is "{reference}-FEE" (see create below), so the
        // lookup must use the SAME suffixed key.
        if (Expense::where('reference', $reference.'-FEE')->where('category', Expense::CATEGORY_GATEWAY_FEE)->exists()) {
            return null;
        }

        return DB::transaction(function () use ($provider, $kobo, $reference, $transactionId, $userId, $meta) {
            return Expense::create([
                'category' => Expense::CATEGORY_GATEWAY_FEE,
                'amount' => Money::fromKobo($kobo),
                'provider' => $provider,
                'reference' => $reference . '-FEE',
                'transaction_id' => $transactionId,
                'user_id' => $userId,
                'note' => "Gateway fee for {$reference} via {$provider}",
                'meta' => $meta,
                'expense_date' => now()->toDateString(),
            ]);
        });
    }

    /**
     * Calculate profit for a transaction.
     */
    public function calculateProfit(float $sellingPrice, ?float $vendorCost): ?float
    {
        if ($vendorCost === null) {
            return null;
        }
        return round($sellingPrice - $vendorCost, 2);
    }

    /**
     * Get finance summary for a date range.
     *
     * @return array{revenue: float, vendor_cost: float, gross_profit: float, expenses: float, net_profit: float, funding: float, gateway_fees: float}
     */
    public function cutoverAt(): \Carbon\Carbon
    {
        $raw = Setting::where('key', 'finance_cutover_at')->value('value');
        if (is_array($raw)) $raw = $raw[0] ?? null;

        try {
            return $raw ? \Carbon\Carbon::parse($raw) : now()->startOfDay();
        } catch (\Throwable) {
            return now()->startOfDay();
        }
    }

    /** Clamp every live finance report to the new-dashboard cutover. */
    private function window(\Carbon\Carbon $from, \Carbon\Carbon $to): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $cutover = $this->cutoverAt();
        if ($from->lt($cutover)) $from = $cutover->copy();

        return [$from, $to];
    }

    public function summary(\Carbon\Carbon $from, \Carbon\Carbon $to): array
    {
        [$from, $to] = $this->window($from, $to);

        $successful = Transaction::where('status', Transaction::STATUS_SUCCESSFUL)
            ->whereBetween('created_at', [$from, $to]);

        $revenue = (float) (clone $successful)->where('service_type', '!=', Transaction::SERVICE_DEPOSIT)->sum('selling_price') ?: (float) (clone $successful)->where('service_type', '!=', 'deposit')->sum('amount');
        $vendorCost = (float) (clone $successful)->where('service_type', '!=', Transaction::SERVICE_DEPOSIT)->sum('vendor_cost');
        $grossProfit = (float) (clone $successful)->where('service_type', '!=', Transaction::SERVICE_DEPOSIT)->sum('profit');

        // If profit column not yet backfilled, calculate as revenue - vendor_cost
        if ($grossProfit == 0 && $vendorCost > 0) {
            $grossProfit = $revenue - $vendorCost;
        }

        $funding = (float) Transaction::where('status', Transaction::STATUS_SUCCESSFUL)
            ->where('service_type', Transaction::SERVICE_DEPOSIT)
            ->whereBetween('created_at', [$from, $to])
            ->sum('amount');

        // Use the expense creation timestamp, not expense_date (which is only
        // a calendar date), otherwise archived expenses from the cutover day
        // leak into the new dashboard.
        $expenses = (float) Expense::whereBetween('created_at', [$from, $to])->sum('amount');
        $gatewayFees = (float) Expense::where('category', Expense::CATEGORY_GATEWAY_FEE)
            ->whereBetween('created_at', [$from, $to])
            ->sum('amount');

        $netProfit = $grossProfit - $expenses;

        return [
            'revenue' => $revenue,
            'vendor_cost' => $vendorCost,
            'gross_profit' => $grossProfit,
            'expenses' => $expenses,
            'net_profit' => $netProfit,
            'funding' => $funding,
            'gateway_fees' => $gatewayFees,
            'from' => $from,
            'to' => $to,
        ];
    }

    /**
     * Breakdown by service and network.
     */
    public function breakdownByService(\Carbon\Carbon $from, \Carbon\Carbon $to): \Illuminate\Support\Collection
    {
        [$from, $to] = $this->window($from, $to);
        return Transaction::where('status', Transaction::STATUS_SUCCESSFUL)
            ->where('service_type', '!=', Transaction::SERVICE_DEPOSIT)
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->selectRaw('service_type, COUNT(*) as cnt, SUM(selling_price) as revenue, SUM(vendor_cost) as cost, SUM(profit) as profit')
            ->groupBy('service_type')
            ->get();
    }

    public function breakdownByProvider(\Carbon\Carbon $from, \Carbon\Carbon $to): \Illuminate\Support\Collection
    {
        [$from, $to] = $this->window($from, $to);
        return Transaction::where('status', Transaction::STATUS_SUCCESSFUL)
            ->where('service_type', '!=', Transaction::SERVICE_DEPOSIT)
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->selectRaw('provider_slug, COUNT(*) as cnt, SUM(selling_price) as revenue, SUM(vendor_cost) as cost, SUM(profit) as profit')
            ->groupBy('provider_slug')
            ->get();
    }

    public function topUsers(\Carbon\Carbon $from, \Carbon\Carbon $to, int $limit = 10): \Illuminate\Support\Collection
    {
        [$from, $to] = $this->window($from, $to);
        return Transaction::where('status', Transaction::STATUS_SUCCESSFUL)
            ->where('service_type', '!=', Transaction::SERVICE_DEPOSIT)
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->selectRaw('user_id, COUNT(*) as cnt, SUM(selling_price) as revenue, SUM(profit) as profit')
            ->groupBy('user_id')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->with('user')
            ->get();
    }
}
