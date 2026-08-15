<?php

namespace App\Http\Controllers\Api;

use App\Support\ServiceCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CableController extends ApiController
{
    public function verify(Request $request)
    {
        $payload = [
            'provider' => $this->lowercase((string) $this->firstInput($request, ['provider'])),
            'smartcard_no' => trim((string) $this->firstInput($request, ['smartcard_no', 'iuc'])),
        ];

        Validator::make($payload, [
            'provider' => ['required', 'string', 'in:dstv,gotv,startimes'],
            'smartcard_no' => ['required', 'string', 'min:8', 'max:15'],
        ])->validate();

        $customerName = strtoupper($payload['provider']) . ' CUSTOMER';

        return $this->success('Smartcard verified.', [
            'provider' => strtoupper($payload['provider']),
            'smartcard_no' => $payload['smartcard_no'],
            'customer_name' => $customerName,
            'customerName' => $customerName,
        ], [
            'customerName' => $customerName,
        ]);
    }

    public function subscribe(Request $request)
    {
        $payload = [
            'provider' => $this->lowercase((string) $this->firstInput($request, ['provider'])),
            'smartcard_no' => trim((string) $this->firstInput($request, ['smartcard_no', 'iuc'])),
            'plan_id' => trim((string) $this->firstInput($request, ['plan_id', 'packageId'])),
            'plan_name' => trim((string) $this->firstInput($request, ['plan_name', 'packageName'], '')),
            'amount' => $this->firstInput($request, ['amount']),
            'customer_name' => trim((string) $this->firstInput($request, ['customer_name', 'customerName'], '')),
            'pin' => trim((string) $this->firstInput($request, ['pin'])),
        ];

        Validator::make($payload, [
            'provider' => ['required', 'string', 'in:dstv,gotv,startimes'],
            'smartcard_no' => ['required', 'string', 'min:8', 'max:15'],
            'plan_id' => ['required', 'string', 'in:' . implode(',', ServiceCatalog::cablePackageIds())],
            'amount' => ['nullable', 'numeric', 'min:1'],
            'customer_name' => ['nullable', 'string'],
            'pin' => ['required', 'digits:4'],
        ])->validate();

        $reference = $this->reference('cab');

        return $this->success('Cable TV subscription successful.', [
            'reference' => $reference,
            'provider' => strtoupper($payload['provider']),
            'smartcard_no' => $payload['smartcard_no'],
            'plan_id' => $payload['plan_id'],
            'plan_name' => $payload['plan_name'],
            'customer_name' => $payload['customer_name'],
            'amount' => $payload['amount'] === null ? null : (float) $payload['amount'],
        ], [
            'reference' => $reference,
        ]);
    }
}
