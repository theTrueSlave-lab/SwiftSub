<?php

use App\Http\Controllers\Api\V1\ResellerApiController;
use App\Http\Controllers\Api\V2\ResellerApiV2Controller;
use App\Http\Controllers\Api\V2\WebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SwiftSub Reseller API v1 (existing)
|--------------------------------------------------------------------------
| Auth: Authorization: Bearer ss_live_… (custom api_keys table — hashed,
| revocable, last_used_at, 60 req/min per key). Tier 3 required.
| Purchases run the same WalletService/VendorRouterService pipeline as web.
*/

Route::prefix('v1')->middleware('api.key')->group(function (): void {
    Route::get('/services', [ResellerApiController::class, 'services'])->name('api.v1.services');
    Route::post('/purchase', [ResellerApiController::class, 'purchase'])->name('api.v1.purchase');
    Route::get('/transactions/{reference}', [ResellerApiController::class, 'status'])->name('api.v1.status');
    Route::get('/wallet', [ResellerApiController::class, 'wallet'])->name('api.v1.wallet');
});

/*
|--------------------------------------------------------------------------
| SwiftSub API v2 — B2B Differentiator
|--------------------------------------------------------------------------
| Features:
|   - Live keys (ss_live_…) + Sandbox keys (ss_test_…) — sandbox simulates
|     success/ineligible/insufficient_balance/failure without spending balance
|   - Outgoing webhooks with HMAC signature + retry + admin alert on 3+ fails
|   - Same classification as NotificationBotService (deterministic)
|   - X-Simulate-Scenario header for testing
|
| Auth: Bearer ss_live_… or ss_test_… via api.v2.key middleware
*/
Route::prefix('v2')->middleware('api.v2.key')->group(function (): void {
    // Core
    Route::get('/services', [ResellerApiV2Controller::class, 'services'])->name('api.v2.services');
    Route::post('/purchase', [ResellerApiV2Controller::class, 'purchase'])->name('api.v2.purchase');
    Route::get('/transactions/{reference}', [ResellerApiV2Controller::class, 'status'])->name('api.v2.status');
    Route::get('/wallet', [ResellerApiV2Controller::class, 'wallet'])->name('api.v2.wallet');

    // Webhooks management
    Route::get('/webhooks', [WebhookController::class, 'index'])->name('api.v2.webhooks.index');
    Route::post('/webhooks', [WebhookController::class, 'store'])->name('api.v2.webhooks.store');
    Route::delete('/webhooks/{id}', [WebhookController::class, 'destroy'])->name('api.v2.webhooks.destroy');
    Route::get('/webhooks/deliveries', [WebhookController::class, 'deliveries'])->name('api.v2.webhooks.deliveries');
    Route::post('/webhooks/{id}/test', [WebhookController::class, 'test'])->name('api.v2.webhooks.test');
});
