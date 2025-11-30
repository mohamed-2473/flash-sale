<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Hold;
use Illuminate\Support\Carbon;

class ProductService
{
    public function getStatus(int $productId): array
    {
        $product = Product::query()->findOrFail($productId);

        $activeHolds = Hold::query()
            ->where('product_id', $product->id)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->count();

        $available = max(0, $product->stock - $product->sold - $activeHolds);

        return [
            'product_id' => $product->id,
            'stock' => $product->stock,
            'sold' => $product->sold,
            'active_holds' => $activeHolds,
            'available' => $available,
            'sale_window' => [
                'starts_at' => optional($product->sale_starts_at)->toISOString(),
                'ends_at' => optional($product->sale_ends_at)->toISOString(),
            ],
        ];
    }
}
