<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ElectricityController extends ApiController
{
    public function verify(Request $request)
    {
        $payload = [
            'disco' => $this->uppercase((string) $this->firstInput($request, ['disco'])),
            'meter_type' => $this->lowercase((string) $this->firstInput($request, ['meter_type', 'meterType'])),
            'meter_no' => trim((string) $this->firstInput($request, ['meter_no', 'meterNumber'])),
        ];

        Validator::make($payload, [
            'disco' => ['required', 'string', 'in:IKEDC,EKEDC,AEDC,IBEDC,KEDCO,PHED,JED,KAEDCO'],
            'meter_type' => ['required', 'string', 'in:prepaid,postpaid'],
            'meter_no' => ['required', 'string', 'min:8'],
        ])->validate();

        $customerName = $payload['disco'] . ' CUSTOMER';
        $address = 'Meter Address for ' . $payload['meter_no'];

        return $this->success('Meter verified successfully.', [
            'disco' => $payload['disco'],
            'meter_type' => $payload['meter_type'],
            'meter_no' => $payload['meter_no'],
            'customer_name' => $customerName,
            'customerName' => $customerName,
            'address' => $address,
        ], [
            'customerName' => $customerName,
            'address' => $address,
        ]);
    }

    public function pay(Request $request)
    {
        $payload = [
            'disco' => $this->uppercase((string) $this->firstInput($request, ['disco'])),
            'meter_type' => $this->lowercase((string) $this->firstInput($request, ['meter_type', 'meterType'])),
            'meter_no' => trim((string) $this->firstInput($request, ['meter_no', 'meterNumber'])),
            'amount' => $this->firstInput($request, ['amount']),
            'phone' => trim((string) $this->firstInput($request, ['phone'])),
            'customer_name' => trim((string) $this->firstInput($request, ['customer_name', 'customerName'], '')),
            'pin' => trim((string) $this->firstInput($request, ['pin'])),
        ];

        Validator::make($payload, [
            'disco' => ['required', 'string', 'in:IKEDC,EKEDC,AEDC,IBEDC,KEDCO,PHED,JED,KAEDCO'],
            'meter_type' => ['required', 'string', 'in:prepaid,postpaid'],
            'meter_no' => ['required', 'string', 'min:8'],
            'amount' => ['required', 'numeric', 'min:500'],
            'phone' => ['required', 'string', 'min:10', 'max:15'],
            'customer_name' => ['nullable', 'string'],
            'pin' => ['required', 'digits:4'],
        ])->validate();

        $reference = $this->reference('elc');
        $token = $payload['meter_type'] === 'prepaid' ? '1122-3344-5566-7788-9900' : null;

        return $this->success('Electricity bill paid successfully.', [
            'reference' => $reference,
            'disco' => $payload['disco'],
            'meter_type' => $payload['meter_type'],
            'meter_no' => $payload['meter_no'],
            'amount' => (float) $payload['amount'],
            'phone' => $payload['phone'],
            'customer_name' => $payload['customer_name'],
            'token' => $token,
        ], [
            'reference' => $reference,
            'token' => $token,
        ]);
    }
}
