<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\HoldStatus;
use App\Http\Requests\StoreHoldRequest;
use App\Models\Hold;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class HoldController extends Controller
{
    /**
     * Create a new hold for a product.
     */
    public function __invoke(StoreHoldRequest $request): JsonResponse
    {
        $hold = DB::transaction(function () use ($request) {

            $product = Product::where('id', $request->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($product->stock < $request->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => ['Insufficient stock available.'],
                ]);
            }

            $product->decrement('stock', $request->quantity);

            $hold = Hold::create([
                'product_id' => $request->product_id,
                'quantity' => $request->quantity,
                'status' => HoldStatus::PENDING,
                'expires_at' => now()->addMinutes(2),
            ]);

            return $hold;
        });

        Cache::forget("product:{$request->product_id}");

        return response()->json([
            'hold_id' => $hold->id,
            'expires_at' => $hold->expires_at,
        ]);
    }
}
