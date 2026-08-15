<?php

namespace App\Http\Controllers\Api;

use App\Support\ServiceCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DataController extends ApiController
{
    public function buy(Request $request)
    {
        $payload = [
            'network' => $this->uppercase((string) $this->firstInput($request, ['network'])),
            'data_type' => $this->uppercase((string) $this->firstInput($request, ['dataType', 'data_type'], 'SME')),
            'package_id' => trim((string) $this->firstInput($request, ['package_id', 'planId'])),
            'plan_name' => trim((string) $this->firstInput($request, ['planName', 'plan_name'], '')),
            'amount' => $this->firstInput($request, ['amount']),
            'phone' => trim((string) $this->firstInput($request, ['phone'])),
            'pin' => trim((string) $this->firstInput($request, ['pin'])),
        ];

        Validator::make($payload, [
            'network' => ['required', 'string', 'in:MTN,GLO,AIRTEL,9MOBILE'],
            'data_type' => ['required', 'string'],
            'package_id' => ['required', 'string', 'in:' . implode(',', ServiceCatalog::dataPlanIds())],
            'amount' => ['nullable', 'numeric', 'min:1'],
            'phone' => ['required', 'string', 'min:10', 'max:15'],
            'pin' => ['required', 'digits:4'],
        ])->validate();

        $reference = $this->reference('dat');

        return $this->success('Data bundle activated successfully.', [
            'reference' => $reference,
            'network' => $payload['network'],
            'data_type' => $payload['data_type'],
            'package_id' => $payload['package_id'],
            'plan_name' => $payload['plan_name'],
            'amount' => $payload['amount'] === null ? null : (float) $payload['amount'],
            'phone' => $payload['phone'],
        ], [
            'reference' => $reference,
        ]);
    }
}
