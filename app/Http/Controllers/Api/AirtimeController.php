<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AirtimeController extends Controller
{
    public function buy(Request $request)
    {
        $validated = $request->validate([
            'network' => ['required', 'string', 'in:MTN,GLO,AIRTEL,9MOBILE'],
            'type'    => ['required', 'string', 'in:vtu,share_sell'],
            'amount'  => ['required', 'numeric', 'min:50', 'max:50000'],
            'phone'   => ['required', 'string', 'min:10', 'max:15'],
            'pin'     => ['required', 'digits:4'],
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Airtime purchased successfully.',
            'data'    => []
        ]);
    }
}