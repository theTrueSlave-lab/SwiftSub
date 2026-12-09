<?php

namespace App\Http\Controllers\Services;

use App\Models\Service;
use Illuminate\Http\Request;

/**
 * Buy Airtime flow: Network → Topup type (VTU | Share & Sell) → Amount
 * (₦50–₦50,000 + quick chips) → Recipient phone → PIN.
 */
class AirtimeController extends AbstractServiceController
{
    protected function view(): string
    {
        return 'services.airtime';
    }

    protected function viewData(): array
    {
        return [
            'savedNumbers' => \App\Models\Beneficiary::where('user_id', auth()->id())->where('category','airtime')->orderBy('label')->get(['id','label','value','network_or_provider']),
            'networks' => ['MTN', 'GLO', 'AIRTEL', '9MOBILE'],
            'logos'    => \App\Support\BrandLogos::urlMap(['MTN', 'GLO', 'AIRTEL', '9MOBILE']),
            'types'    => ['VTU' => 'VTU', 'SHARE_SELL' => 'Share & Sell'],
            'chips'    => [100, 200, 500, 1000, 2000, 5000],
            'min'      => (int) config('vendor.airtime.min'),
            'max'      => (int) config('vendor.airtime.max'),
        ];
    }

    protected function rules(Request $request): array
    {
        return array_merge_recursive([
            'network' => ['required', 'string', 'in:MTN,GLO,AIRTEL,9MOBILE'],
            'type'    => ['required', 'string', 'in:VTU,SHARE_SELL'],
            'amount'  => ['required', 'numeric', 'min:'.config('vendor.airtime.min'), 'max:'.config('vendor.airtime.max')],
            'phone'   => ['required', 'digits:11'],
        ], $this->networkAgreementRules($request));
    }

    protected function resolveService(Request $request): Service
    {
        return Service::active()
            ->category(Service::CATEGORY_AIRTIME)
            ->where('network_or_provider', strtoupper((string) $request->input('network')))
            ->where('type_or_subcategory', strtoupper((string) $request->input('type')))
            ->firstOrFail();
    }

    protected function recipientDetails(Request $request, Service $service): array
    {
        return [
            'network' => $request->input('network'),
            'type'    => $request->input('type') === 'SHARE_SELL' ? 'Share & Sell' : 'VTU',
            'phone'   => $request->input('phone'),
        ];
    }

    protected function amount(Request $request, Service $service): float
    {
        return (float) $request->input('amount');
    }

    protected function vendorPayload(Request $request, Service $service): array
    {
        return [
            'service'   => 'airtime',
            'provider'  => $service->network_or_provider,
            'plan'      => $service->type_or_subcategory,
            'amount'    => (float) $request->input('amount'),
            'recipient' => $this->recipientDetails($request, $service),
        ];
    }
}
