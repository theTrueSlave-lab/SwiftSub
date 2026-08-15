<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WalletController extends ApiController
{
    public function fundInitialize(Request $request)
    {
        $payload = [
            'amount' => $this->firstInput($request, ['amount']),
            'gateway' => $this->lowercase((string) $this->firstInput($request, ['gateway'], 'paystack')),
        ];

        Validator::make($payload, [
            'amount' => ['required', 'numeric', 'min:100'],
            'gateway' => ['required', 'string', 'in:paystack,flutterwave'],
        ])->validate();

        $reference = $this->reference('wal');
        $authorizationUrl = sprintf(
            'https://checkout.example.com/%s/%s',
            $payload['gateway'],
            strtolower($reference)
        );

        return $this->success('Payment initialized.', [
            'reference' => $reference,
            'gateway' => $payload['gateway'],
            'amount' => (float) $payload['amount'],
            'checkout_url' => $authorizationUrl,
            'authorization_url' => $authorizationUrl,
        ], [
            'reference' => $reference,
            'authorization_url' => $authorizationUrl,
        ]);
    }
}
