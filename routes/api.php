<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductStatusController;
use App\Http\Controllers\HoldController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\WebhookController;

// Product status endpoint
Route::get('/products/{id}/status', [ProductStatusController::class, 'show']);

// Hold endpoints
Route::post('/holds', [HoldController::class, 'store']);
Route::delete('/holds/{hold_id}', [HoldController::class, 'destroy']);

// Checkout endpoint (with idempotency middleware)
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('idempotency');

// Webhook endpoint
Route::post('/webhooks/payment', [WebhookController::class, 'payment']);
