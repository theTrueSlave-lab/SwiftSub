<?php

namespace App\Http\Controllers\Services;

use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Cable TV flow: Provider (DSTV/GOTV/STARTIMES) → IUC / Smartcard number
 * + inline "Verify" (validates decoder ownership) → Plan grid → PIN.
 */
class CableController extends AbstractServiceController
{
    private const PROVIDERS = [
        'DSTV'      => 'DSTV',
        'GOTV'      => 'GOTV',
        'STARTIMES' => 'Startimes',
    ];

    protected function view(): string
    {
        return 'services.cable';
    }

    protected function viewData(): array
    {
        $rawPlans = Service::active()
                ->category(Service::CATEGORY_CABLE)
                ->orderBy('selling_price')
                ->get()
                ->map(fn (Service $s) => [
                    'id'       => $s->id,
                    'provider' => $s->network_or_provider,
                    'name'     => $s->name,
                    'price'    => (float) $s->selling_price,
                    'duration' => $s->type_or_subcategory ?? 'Monthly',
                    'dedup_key' => strtolower($s->network_or_provider.'|'.$s->name),
                ]);

        // Only cheapest of same plan (same provider + name)
        $cheapestPlans = $rawPlans
            ->groupBy('dedup_key')
            ->map(fn($g) => $g->sortBy('price')->first())
            ->values();

        return [
            'savedNumbers' => \App\Models\Beneficiary::where('user_id', auth()->id())->where('category','cable')->orderBy('label')->get(['id','label','value','network_or_provider']),
            'providers' => self::PROVIDERS,
            'logos'     => \App\Support\BrandLogos::urlMap(array_keys(self::PROVIDERS)),
            'plans'     => $cheapestPlans,
        ];
    }

    protected function rules(Request $request): array
    {
        return [
            'provider'     => ['required', 'string', 'in:'.implode(',', array_keys(self::PROVIDERS))],
            'iuc_number'   => ['required', 'digits_between:8,13'],
            'customer_name'=> ['required', 'string', 'max:120'],
            'plan_id'      => ['required', 'integer', 'exists:services,id'],
        ];
    }

    protected function resolveService(Request $request): Service
    {
        return Service::active()
            ->category(Service::CATEGORY_CABLE)
            ->where('network_or_provider', strtoupper((string) $request->input('provider')))
            ->whereKey((int) $request->input('plan_id'))
            ->firstOrFail();
    }

    protected function recipientDetails(Request $request, Service $service): array
    {
        return [
            'provider'     => $service->network_or_provider,
            'iuc'          => $request->input('iuc_number'),
            'customer_name'=> $request->input('customer_name'),
            'plan'         => $service->name,
        ];
    }

    /**
     * GET /services/cable/verify-iuc — decoder ownership validation.
     */
    public function verifyIuc(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provider'   => ['required', 'string'],
            'iuc_number' => ['required', 'digits_between:8,13'],
        ]);

        $result = $this->router->verifyIdentity(
            'cable',
            (string) $validated['provider'],
            (string) $validated['iuc_number'],
        );

        if (! $result['valid']) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Smartcard / IUC number not recognised. Please check and try again.',
            ], 422);
        }

        return response()->json([
            'status'        => 'success',
            'customer_name' => $result['customer_name'],
        ]);
    }
}
