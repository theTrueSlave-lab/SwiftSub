<?php

/**
 * Mock Alrahuz/Maskawa-compatible VTU vendor for integration simulation.
 * Implements the shared Token-VTU contract:
 *   POST /api/data/   {network:int, mobile_number, plan:int, Ported_number:true[, payment_medium]}
 *   POST /api/topup/  {network:int, amount, mobile_number, Ported_number:true, airtime_type:"VTU"}
 *   GET  /api/user/   → {status:true, data:{balance}}
 * Auth: Authorization: Token <token>  (two accepted tokens, one per "vendor")
 */

declare(strict_types=1);

$file = __DIR__.'/mock-vendor.log';
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$body = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];

file_put_contents($file, json_encode([
    't' => date('H:i:s'), 'm' => $method, 'p' => $path, 'auth' => $auth, 'body' => $body,
])."\n", FILE_APPEND);

header('Content-Type: application/json');

// Token check — mirrors the real vendors' Token auth.
$validTokens = ['Token mock_alrahuz_token', 'Token mock_maskawa_token'];
if (! in_array($auth, $validTokens, true)) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid token']);
    return;
}

if ($method === 'GET' && $path === '/api/user/') {
    echo json_encode(['status' => true, 'data' => ['name' => 'SwiftSub Vendor', 'balance' => '₦99,450.25']]);
    return;
}

if ($method === 'POST' && $path === '/api/data/') {
    // Validate the documented contract strictly, like a real vendor would.
    $ok = isset($body['network'], $body['mobile_number'], $body['plan'], $body['Ported_number'])
        && is_int($body['network']) && $body['network'] > 0
        && is_int($body['plan']) && $body['plan'] > 0
        && preg_match('/^\d{11}$/', (string) $body['mobile_number'])
        && $body['Ported_number'] === true;

    if (! $ok) {
        // e.g. the (int) cast of a non-numeric plan code → plan 0 → rejected.
        echo json_encode(['status' => 'failed', 'message' => 'Invalid data request payload']);
        return;
    }

    echo json_encode(['status' => 'success', 'message' => 'Data delivered', 'plan' => $body['plan']]);
    return;
}

if ($method === 'POST' && $path === '/api/topup/') {
    $ok = isset($body['network'], $body['amount'], $body['mobile_number'], $body['Ported_number'], $body['airtime_type'])
        && is_int($body['network']) && $body['network'] > 0
        && ((float) $body['amount']) >= 50
        && preg_match('/^\d{11}$/', (string) $body['mobile_number'])
        && $body['Ported_number'] === true;

    echo json_encode($ok
        ? ['status' => 'success', 'message' => 'Airtime delivered']
        : ['status' => 'failed', 'message' => 'Invalid topup payload']);
    return;
}

http_response_code(404);
echo json_encode(['status' => 'error', 'message' => 'Unknown endpoint']);
