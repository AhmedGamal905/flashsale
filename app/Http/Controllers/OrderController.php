<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\HoldStatus;
use App\Enums\OrderStatus;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Hold;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OrderController extends Controller
{
    /**
     * Create a new order from a hold.
     */
    public function __invoke(StoreOrderRequest $request): JsonResponse
    {
        $order = DB::transaction(function () use ($request) {
            
            $hold = Hold::where('id', $request->hold_id)
            ->lockForUpdate()
            ->firstOrFail();
            
            // Validate hold status
            if ($hold->status !== HoldStatus::PENDING) {
                throw ValidationException::withMessages([
                    'hold_id' => ['Hold status must be pending.'],
                ]);
            }
            
            // Validate hold expiration
            if ($hold->expires_at <= now()) {
                throw ValidationException::withMessages([
                    'hold_id' => ['Hold has expired.'],
                ]);
            }

            // Check for duplicate order
            if (Order::where('hold_id', $request->hold_id)->exists()) {
                throw ValidationException::withMessages([
                    'hold_id' => ['Order already exists for this hold.'],
                ]);
            }

            $product = Product::findOrFail($hold->product_id);

            $totalAmount = $product->price * $hold->quantity;

            $order = Order::create([
                'hold_id' => $hold->id,
                'product_id' => $hold->product_id,
                'total_amount' => $totalAmount,
                'status' => OrderStatus::PENDING,
            ]);

            return $order;
        });

        return response()->json([
            'order_id' => $order->id,
            'status' => $order->status->value,
            'total_price' => $order->total_amount,
        ]);
    }
}
