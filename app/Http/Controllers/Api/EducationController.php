<?php

namespace App\Http\Controllers\Api;

use App\Support\ServiceCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EducationController extends ApiController
{
    public function buy(Request $request)
    {
        $payload = [
            'exam_body' => $this->lowercase((string) $this->firstInput($request, ['exam_body', 'exam'])),
            'product_id' => trim((string) $this->firstInput($request, ['product_id', 'productId'])),
            'product_name' => trim((string) $this->firstInput($request, ['product_name', 'productName'], '')),
            'unit_price' => $this->firstInput($request, ['unit_price', 'unitPrice']),
            'quantity' => $this->firstInput($request, ['quantity'], 1),
            'profile_code' => trim((string) $this->firstInput($request, ['profile_code', 'profileCode'], '')),
            'phone' => trim((string) $this->firstInput($request, ['phone'])),
            'pin' => trim((string) $this->firstInput($request, ['pin'])),
        ];

        Validator::make($payload, [
            'exam_body' => ['required', 'string', 'in:waec,neco,nabteb,jamb'],
            'product_id' => ['required', 'string', 'in:' . implode(',', ServiceCatalog::educationProductIds())],
            'product_name' => ['nullable', 'string'],
            'unit_price' => ['nullable', 'numeric', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'profile_code' => ['nullable', 'required_if:exam_body,jamb', 'string'],
            'phone' => ['required', 'string', 'min:10', 'max:15'],
            'pin' => ['required', 'digits:4'],
        ])->validate();

        $pins = [];
        $quantity = (int) $payload['quantity'];

        for ($index = 0; $index < $quantity; $index++) {
            $pins[] = strtoupper(substr(hash('sha256', $payload['product_id'] . $index . microtime(true)), 0, 10));
        }

        $reference = $this->reference('edu');

        return $this->success('Education pins generated successfully.', [
            'reference' => $reference,
            'exam_body' => $payload['exam_body'],
            'product_id' => $payload['product_id'],
            'product_name' => $payload['product_name'],
            'unit_price' => $payload['unit_price'] === null ? null : (float) $payload['unit_price'],
            'quantity' => $quantity,
            'phone' => $payload['phone'],
            'pins' => $pins,
        ], [
            'reference' => $reference,
            'pins' => $pins,
        ]);
    }
}
