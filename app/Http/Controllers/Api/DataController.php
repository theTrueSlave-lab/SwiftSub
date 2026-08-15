<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DataController extends Controller
{
    public function buy(Request $request)
    {
        $validated = $request->validate([
            'network'    => ['required', 'string', 'in:MTN,GLO,AIRTEL,9MOBILE'],
            'package_id' => ['required', 'string'],
            'phone'      => ['required', 'string', 'min:10', 'max:15'],
            'pin'        => ['required', 'digits:4'],
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Data bundle activated successfully.'
        ]);
    }
}