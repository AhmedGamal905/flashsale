<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\HoldStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Hold;
use App\Models\Order;
use App\Models\Product;
use App\Models\WebhookAttempt;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class ProcessPaymentWebhookJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly array $data,
    ) {}

    /**
     * The unique ID of the job.
     */
    public function uniqueId(): string
    {
        return $this->data['idempotency_key'];
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $idempotencyKey = $this->data['idempotency_key'];
        $orderId = $this->data['order_id'];
        $status = $this->data['status'];

        try {
            DB::transaction(function () use ($idempotencyKey, $orderId, $status) {

                $existingAttempt = WebhookAttempt::where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingAttempt) {
                    Log::info("Webhook duplicate detected: {$idempotencyKey}");

                    return;
                }

                $attempt = WebhookAttempt::create([
                    'idempotency_key' => $idempotencyKey,
                    'order_id' => $orderId,
                    'payment_status' => $status,
                ]);

                $order = Order::where('id', $orderId)
                    ->lockForUpdate()
                    ->first();

                if ($order->status !== OrderStatus::PENDING) {
                    Log::info("Order already processed: {$orderId}, status: {$order->status->value}");
                    $attempt->update(['processed_at' => now()]);

                    return;
                }

                $hold = Hold::where('id', $order->hold_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $paymentStatus = PaymentStatus::from($status);

                if ($paymentStatus === PaymentStatus::SUCCESS) {
                    $order->update(['status' => OrderStatus::PAID]);
                    $hold->update(['status' => HoldStatus::COMPLETED]);
                } elseif ($paymentStatus === PaymentStatus::FAILURE) {
                    $order->update(['status' => OrderStatus::CANCELLED]);
                    $hold->update(['status' => HoldStatus::CANCELLED]);

                    $product = Product::where('id', $order->product_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $product->increment('stock', $hold->quantity);

                    Cache::forget("product:{$order->product_id}");
                }

                $attempt->update(['processed_at' => now()]);
            });

            Log::info("Webhook processed: {$idempotencyKey}, order: {$orderId}, result: {$status}");
        } catch (\Exception $error) {
            Log::error("Webhook processing failed: {$idempotencyKey}", [
                'error' => $error->getMessage(),
            ]);

            throw $error;
        }
    }
}
