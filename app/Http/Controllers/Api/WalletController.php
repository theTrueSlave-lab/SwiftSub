<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function fundInitialize(Request $request)
    {
        $validated = $request->validate([
            'amount'   => ['required', 'numeric', 'min:100'],
            'gateway'  => ['required', 'string', 'in:paystack,flutterwave'],
        ]);

        // TODO: Initialize payment with selected gateway and retrieve authorization URL
        
        return response()->json([
            'status'  => 'success',
            'message' => 'Payment initialized.',
            'data'    => ['checkout_url' => 'https://checkout.paystack.com/xxx']
        ]);
    }
}