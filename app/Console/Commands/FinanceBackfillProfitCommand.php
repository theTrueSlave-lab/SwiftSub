<?php

namespace App\Console\Commands;

use App\Models\ProviderServiceCode;
use App\Models\Transaction;
use Illuminate\Console\Command;

class FinanceBackfillProfitCommand extends Command
{
    protected $signature = 'finance:backfill-profit {--limit=1000 : Limit to process} {--recalculate : Recalculate existing profit values, including multi-pin Education transactions}';
    protected $description = 'Backfill vendor_cost, selling_price, profit for old transactions where possible';

    public function handle(): int
    {
        $limit = (int) $this->option('limit');

        $query = Transaction::where('service_type', '!=', 'deposit')
            ->where('status', Transaction::STATUS_SUCCESSFUL)
            ->when(! $this->option('recalculate'), fn ($q) => $q->whereNull('profit'))
            ->latest('id')
            ->limit($limit);

        $count = $query->count();
        $this->info("Found {$count} transactions without profit to backfill");

        $updated = 0;

        $query->chunkById(200, function ($txs) use (&$updated) {
            foreach ($txs as $tx) {
                $selling = (float) $tx->amount;
                $vendorCost = null;
                $provider = $tx->provider_slug ?? $tx->vendor_response_payload['routing']['provider'] ?? null;

                // Match the exact provider mapping. Education is matched by
                // exam board because WAEC, NECO and NABTEB have different costs.
                if ($provider) {
                    try {
                        $apiProvider = \App\Models\ApiProvider::where('slug', $provider)->first();
                        if ($apiProvider) {
                            $serviceQuery = \App\Models\Service::where('category', $tx->service_type);
                            if ($tx->service_type === 'education') {
                                $exam = strtoupper((string) ($tx->recipient_details['exam'] ?? $tx->recipient_details['service_name'] ?? ''));
                                $board = collect(['WAEC', 'NECO', 'NABTEB'])
                                    ->first(fn ($name) => str_contains($exam, $name));
                                if ($board !== null) $serviceQuery->where('network_or_provider', $board);
                            }
                            $service = $serviceQuery->first();
                            if ($service) {
                                $mapping = ProviderServiceCode::where('service_id', $service->id)
                                    ->where('api_provider_id', $apiProvider->id)
                                    ->first();
                                if ($mapping && $mapping->vendor_cost !== null) {
                                    $vendorCost = (float) $mapping->vendor_cost;
                                }
                            }
                        }
                    } catch (\Throwable $e) {
                        // ignore and leave the transaction unchanged
                    }
                }

                // If still null, use service cost_price as estimate
                if ($vendorCost === null) {
                    $service = \App\Models\Service::where('category', $tx->service_type)->first();
                    if ($service && $service->cost_price) {
                        $vendorCost = (float) $service->cost_price;
                    }
                }

                if ($vendorCost !== null && $tx->service_type === 'education') {
                    $quantity = max(1, (int) ($tx->recipient_details['quantity'] ?? 1));
                    $vendorCost = round($vendorCost * $quantity, 2);
                }

                if ($vendorCost !== null) {
                    $profit = round($selling - $vendorCost, 2);
                    $tx->forceFill([
                        'vendor_cost' => number_format($vendorCost, 2, '.', ''),
                        'selling_price' => number_format($selling, 2, '.', ''),
                        'profit' => number_format($profit, 2, '.', ''),
                        'provider_slug' => $provider ? substr($provider, 0, 60) : null,
                    ])->save();
                    $updated++;
                }
            }
        });

        $this->info("Backfilled {$updated} transactions");

        return 0;
    }
}
