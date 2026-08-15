<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CableController extends Controller
{
    public function verify(Request $request)
    {
        $validated = $request->validate([
            'provider'       => ['required', 'string', 'in:dstv,gotv,startimes'],
            'smartcard_no'   => ['required', 'string', 'min:8', 'max:15'],
        ]);

        // TODO: Call provider API to resolve customer name
        
        return response()->json([
            'status'  => 'success',
            'message' => 'Smartcard verified.',
            'data'    => ['customer_name' => 'JOHN DOE'] 
        ]);
    }

    public function subscribe(Request $request)
    {
        $validated = $request->validate([
            'provider'     => ['required', 'string', 'in:dstv,gotv,startimes'],
            'smartcard_no' => ['required', 'string'],
            'plan_id'      => ['required', 'string'],
            'pin'          => ['required', 'digits:4'],
        ]);

        // TODO: Process payment and API subscription
        
        return response()->json([
            'status'  => 'success',
            'message' => 'Cable TV subscription successful.'
        ]);
    }
}