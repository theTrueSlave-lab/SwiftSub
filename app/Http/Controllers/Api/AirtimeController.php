<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AirtimeController extends ApiController
{
    public function buy(Request $request)
    {
        $payload = [
            'network' => $this->uppercase((string) $this->firstInput($request, ['network'])),
            'type' => $this->lowercase((string) $this->firstInput($request, ['type'], 'vtu')),
            'amount' => $this->firstInput($request, ['amount']),
            'phone' => trim((string) $this->firstInput($request, ['phone'])),
            'pin' => trim((string) $this->firstInput($request, ['pin'])),
        ];

        if ($payload['type'] === 'share & sell') {
            $payload['type'] = 'share_sell';
        }

        Validator::make($payload, [
            'network' => ['required', 'string', 'in:MTN,GLO,AIRTEL,9MOBILE'],
            'type' => ['required', 'string', 'in:vtu,share_sell'],
            'amount' => ['required', 'numeric', 'min:50', 'max:50000'],
            'phone' => ['required', 'string', 'min:10', 'max:15'],
            'pin' => ['required', 'digits:4'],
        ])->validate();

        $reference = $this->reference('air');

        return $this->success('Airtime purchased successfully.', [
            'reference' => $reference,
            'network' => $payload['network'],
            'type' => $payload['type'],
            'amount' => (float) $payload['amount'],
            'phone' => $payload['phone'],
        ], [
            'reference' => $reference,
        ]);
    }
}
