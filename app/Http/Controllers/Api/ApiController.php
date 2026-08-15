<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

abstract class ApiController extends Controller
{
    protected function firstInput(Request $request, array $keys, mixed $default = null): mixed
    {
        foreach ($keys as $key) {
            $value = $request->input($key);

            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return $default;
    }

    protected function uppercase(?string $value): ?string
    {
        return $value === null ? null : strtoupper(trim($value));
    }

    protected function lowercase(?string $value): ?string
    {
        return $value === null ? null : strtolower(trim($value));
    }

    protected function reference(string $prefix): string
    {
        return strtoupper($prefix) . '-' . Str::upper(Str::random(10));
    }

    protected function success(string $message, array $data = [], array $extra = [], int $status = 200): JsonResponse
    {
        return response()->json(array_merge([
            'status' => 'success',
            'message' => $message,
            'data' => $data,
        ], $extra), $status);
    }
}
