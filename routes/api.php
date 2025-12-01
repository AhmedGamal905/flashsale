<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HoldController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;

Route::get('/', function () {
    return response()->json(['message' => 'Welcome to the API!']);
});

// Product
Route::get('/products/{id}', ProductController::class);

// Hold
Route::post('/holds', HoldController::class);

// Order
Route::post('/orders', OrderController::class);
