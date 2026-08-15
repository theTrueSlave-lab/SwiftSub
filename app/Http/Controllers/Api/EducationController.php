<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class EducationController extends Controller
{
    public function buy(Request $request)
    {
        $validated = $request->validate([
            'exam_body' => ['required', 'string', 'in:waec,neco,nabteb,jamb'],
            'quantity'  => ['required', 'integer', 'min:1', 'max:20'],
            'profile_code' => ['nullable', 'required_if:exam_body,jamb', 'string'],
            'pin'       => ['required', 'digits:4'],
        ]);

        // TODO: Generate scratch cards or process JAMB UTME/DE registration

        return response()->json([
            'status'  => 'success',
            'message' => 'Education pins generated successfully.',
            'data'    => ['pins' => ['1234567890', '0987654321']]
        ]);
    }
}