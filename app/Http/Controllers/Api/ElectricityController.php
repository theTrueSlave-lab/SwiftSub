<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ElectricityController extends Controller
{
    public function verify(Request $request)
    {
        $validated = $request->validate([
            'disco'      => ['required', 'string', 'in:IKEDC,EKEDC,AEDC,IBEDC,KEDCO,PHED,JED,KAEDCO'],
            'meter_type' => ['required', 'string', 'in:prepaid,postpaid'],
            'meter_no'   => ['required', 'string', 'min:8'],
        ]);

        // TODO: Validate meter number via API

        return response()->json([
            'status'  => 'success',
            'message' => 'Meter verified successfully.',
            'data'    => ['customer_name' => 'JANE DOE', 'address' => '123 Utility Ave']
        ]);
    }

    public function pay(Request $request)
    {
        $validated = $request->validate([
            'disco'      => ['required', 'string'],
            'meter_type' => ['required', 'string', 'in:prepaid,postpaid'],
            'meter_no'   => ['required', 'string'],
            'amount'     => ['required', 'numeric', 'min:500'],
            'phone'      => ['required', 'string'],
            'pin'        => ['required', 'digits:4'],
        ]);

        // TODO: Process payment and return electricity token (if prepaid)

        return response()->json([
            'status'  => 'success',
            'message' => 'Electricity bill paid successfully.',
            'data'    => ['token' => '1122-3344-5566-7788-9900']
        ]);
    }
}