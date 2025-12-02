<?php

use App\Http\Controllers\HoldController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Product
Route::get('/products/{id}', ProductController::class);

// Hold
Route::post('/holds', HoldController::class);

// Order
Route::post('/orders', OrderController::class);

// Webhook for payment
Route::post('/payments/webhook', [WebhookController::class, 'handle']);
