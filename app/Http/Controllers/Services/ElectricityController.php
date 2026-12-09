<?php

namespace App\Http\Controllers\Services;

use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Electricity bill flow: Disco → Meter type (Prepaid/Postpaid) → Meter
 * number + inline "Verify" (fetches customer name) → Amount (min ₦500)
 * → PIN.
 */
class ElectricityController extends AbstractServiceController
{
    private const DISCOS = [
        'IKEJA_ELECTRIC'    => 'Ikeja Electric',
        'EKO_ELECTRIC'      => 'Eko Electric',
        'KANO_ELECTRIC'     => 'Kano Electric',
        'PORTHARCOURT_ELECTRIC' => 'Port Harcourt Electric',
        'JOS_ELECTRIC'      => 'Jos Electric',
        'IBADAN_ELECTRIC'   => 'Ibadan Electric',
        'KADUNA_ELECTRIC'   => 'Kaduna Electric',
        'ABUJA_ELECTRIC'    => 'Abuja Electric',
    ];

    protected function view(): string
    {
        return 'services.electricity';
    }

    protected function viewData(): array
    {
        return [
            'savedNumbers' => \App\Models\Beneficiary::where('user_id', auth()->id())->where('category','electricity')->orderBy('label')->get(['id','label','value','network_or_provider']),
            'discos' => self::DISCOS,
            'types'  => ['PREPAID' => 'Prepaid', 'POSTPAID' => 'Postpaid'],
            'chips'  => [1000, 2000, 5000, 10000, 20000, 50000],
            'min'    => (int) config('vendor.electricity.min'),
        ];
    }

    protected function rules(Request $request): array
    {
        return [
            'disco'        => ['required', 'string', 'in:'.implode(',', array_keys(self::DISCOS))],
            'meter_type'   => ['required', 'in:PREPAID,POSTPAID'],
            'meter_number' => ['required', 'digits_between:10,13'],
            'customer_name'=> ['required', 'string', 'max:120'],
            'amount'       => ['required', 'numeric', 'min:'.config('vendor.electricity.min')],
        ];
    }

    protected function resolveService(Request $request): Service
    {
        return Service::active()
            ->category(Service::CATEGORY_ELECTRICITY)
            ->where('network_or_provider', strtoupper((string) $request->input('disco')))
            ->where('type_or_subcategory', strtoupper((string) $request->input('meter_type')))
            ->firstOrFail();
    }

    protected function recipientDetails(Request $request, Service $service): array
    {
        return [
            'disco'         => $service->network_or_provider,
            'meter_type'    => $request->input('meter_type'),
            'meter_number'  => $request->input('meter_number'),
            'customer_name' => $request->input('customer_name'),
        ];
    }

    protected function amount(Request $request, Service $service): float
    {
        return (float) $request->input('amount');
    }

    protected function vendorPayload(Request $request, Service $service): array
    {
        return [
            'service'   => 'electricity',
            'provider'  => $service->network_or_provider,
            'plan'      => $service->type_or_subcategory,
            'amount'    => (float) $request->input('amount'),
            'recipient' => $this->recipientDetails($request, $service),
        ];
    }

    /**
     * GET /services/electricity/verify-meter — inline meter verification.
     */
    public function verifyMeter(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'disco'        => ['required', 'string'],
            'meter_type'   => ['required', 'in:PREPAID,POSTPAID'],
            'meter_number' => ['required', 'digits_between:10,13'],
        ]);

        $result = $this->router->verifyIdentity(
            'electricity',
            (string) $validated['disco'],
            (string) $validated['meter_number'],
            ['meter_type' => (string) $validated['meter_type']],
        );

        if (! $result['valid']) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Meter number not found for this disco. Please check and try again.',
            ], 422);
        }

        return response()->json([
            'status'        => 'success',
            'customer_name' => $result['customer_name'],
        ]);
    }
}
