<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, string $id): ProductResource
    {

        $product = Cache::remember(
            Product::getCacheKey($id),
            now()->addMinutes(2),
            fn () => Product::findOrFail($id)
        );

        return ProductResource::make($product);
    }
}
