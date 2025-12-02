<?php

declare(strict_types=1);

use App\Enums\HoldStatus;
use App\Enums\OrderStatus;
use App\Models\Hold;
use App\Models\Order;
use App\Models\Product;
use App\Models\WebhookAttempt;
use Illuminate\Support\Facades\Artisan;

test('prevents overselling with parallel hold requests', function () {
    $product = Product::factory()->create(['stock' => 10]);

    $responses = collect(range(1, 20))->map(function () use ($product) {
        return $this->postJson('/api/holds', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
    });

    $successCount = $responses->filter(fn ($response) => $response->isSuccessful())->count();
    expect($successCount)->toBe(10);

    $product->refresh();
    expect($product->stock)->toBe(0);
});

test('expired holds return stock to product', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $hold = Hold::factory()->create([
        'product_id' => $product->id,
        'quantity' => 5,
        'status' => HoldStatus::PENDING,
        'expires_at' => now()->subMinute(),
    ]);

    Artisan::call('holds:expire');

    $hold->refresh();
    expect($hold->status)->toBe(HoldStatus::EXPIRED);

    $product->refresh();
    expect($product->stock)->toBe(15);
});

test('same webhook processed only once', function () {
    $order = Order::factory()->create(['status' => OrderStatus::PENDING]);
    $key = 'test-idempotency-key-123';

    foreach (range(1, 5) as $i) {
        $this->postJson('/api/payments/webhook', [
            'idempotency_key' => $key,
            'order_id' => $order->id,
            'status' => 'success',
        ])->assertAccepted();
    }

    Artisan::call('queue:work', ['--stop-when-empty' => true]);

    expect(WebhookAttempt::where('idempotency_key', $key)->count())->toBe(1);

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::PAID);
});

test('webhook requires order to exist before processing', function () {
    $hold = Hold::factory()->create(['status' => HoldStatus::PENDING]);
    $key = 'webhook-key';
    $orderId = 999999;

    $this->postJson('/api/payments/webhook', [
        'idempotency_key' => $key,
        'order_id' => $orderId,
        'status' => 'success',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['order_id']);

    $order = Order::factory()->create([
        'id' => $orderId,
        'hold_id' => $hold->id,
        'status' => OrderStatus::PENDING,
    ]);

    $this->postJson('/api/payments/webhook', [
        'idempotency_key' => $key,
        'order_id' => $order->id,
        'status' => 'success',
    ])->assertAccepted();

    Artisan::call('queue:work', ['--stop-when-empty' => true]);

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::PAID);
});
