<?php

use App\Http\Controllers\Api\AirtimeController;
use App\Http\Controllers\Api\CableController;
use App\Http\Controllers\Api\DataController;
use App\Http\Controllers\Api\EducationController;
use App\Http\Controllers\Api\ElectricityController;
use App\Http\Controllers\Api\WalletController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/airtime/buy', [AirtimeController::class, 'buy']);
    
    Route::post('/data/buy', [DataController::class, 'buy']);
    
    Route::post('/cable/verify', [CableController::class, 'verify']);
    Route::post('/cable/subscribe', [CableController::class, 'subscribe']);
    
    Route::post('/electricity/verify', [ElectricityController::class, 'verify']);
    Route::post('/electricity/pay', [ElectricityController::class, 'pay']);
    
    Route::post('/education/buy', [EducationController::class, 'buy']);
    
    Route::post('/wallet/fund/initialize', [WalletController::class, 'fundInitialize']);
});
