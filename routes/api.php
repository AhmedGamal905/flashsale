<?php

use App\Http\Controllers\HoldController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['message' => 'Welcome to the API!']);
});

// Product
Route::get('/products/{id}', ProductController::class);

// Hold
Route::post('/holds', HoldController::class);

// Order
Route::post('/orders', OrderController::class);

// Webhook
Route::post('/webhooks/payment', [WebhookController::class, 'handle']);
