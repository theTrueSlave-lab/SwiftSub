<?php

namespace App\Services;

use App\Models\PaymentGateway;
use App\Models\User;
use App\Models\VirtualAccount;
use Illuminate\Support\Collection;

/**
 * Slug-keyed resolver so wallet funding isn't hard-injected to
 * PaymentPointService. Each DRIVER_SLUGS gateway gets its own service
 * instance; driver-less rows are ignored (never selectable).
 */
class PaymentGatewayResolver
{
    /** @return array<string, object> slug → service instance (driven slugs only) */
    public function services(): array
    {
        return [
            'paymentpoint' => app(PaymentPointService::class),
            'monnify'      => app(MonnifyService::class),
        ];
    }

    public function service(string $slug): ?object
    {
        return $this->services()[$slug] ?? null;
    }

    /**
     * ACTIVE + driver-backed gateway rows, ready for the funding page.
     *
     * @return Collection<int, array{gateway: PaymentGateway, service: object, va: ?VirtualAccount}>
     */
    public function activeFundingOptions(User $user): Collection
    {
        return PaymentGateway::query()
            ->where('is_active', true)
            ->whereIn('slug', PaymentGateway::DRIVER_SLUGS)
            ->orderByDesc('priority')
            ->get()
            ->map(fn (PaymentGateway $gateway) => [
                'gateway' => $gateway,
                'service' => $this->service($gateway->slug),
                'va'      => VirtualAccount::where('user_id', $user->id)
                    ->where('provider', $gateway->slug === 'monnify' ? 'monnify' : 'paymentpoint')
                    ->latest()
                    ->first(),
            ])
            ->values();
    }
}
