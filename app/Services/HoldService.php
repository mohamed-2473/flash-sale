<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Hold;
use App\Exceptions\FlashSaleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class HoldService
{
    private const HOLD_TTL_MINUTES = 2;

    /**
     * Create a hold for a product with concurrency safety
     */
    public function createHold(int $productId, string $userRef): array
    {
        return DB::transaction(function () use ($productId, $userRef) {
            // Lock the product row to prevent race conditions
            $product = Product::query()
                ->where('id', $productId)
                ->lockForUpdate()
                ->firstOrFail();

            // Validate sale window
            $now = now();
            if ($product->sale_starts_at && $now->lt($product->sale_starts_at)) {
                throw new FlashSaleException('Sale has not started yet', Response::HTTP_FORBIDDEN);
            }
            if ($product->sale_ends_at && $now->gt($product->sale_ends_at)) {
                throw new FlashSaleException('Sale has ended', Response::HTTP_FORBIDDEN);
            }

            // Count active holds
            $activeHolds = Hold::query()
                ->where('product_id', $productId)
                ->whereNull('consumed_at')
                ->where('expires_at', '>', $now)
                ->count();

            // Calculate availability
            $available = $product->stock - $product->sold - $activeHolds;

            if ($available <= 0) {
                Log::warning('Hold creation failed: no availability', [
                    'product_id' => $productId,
                    'user_ref' => $userRef,
                    'stock' => $product->stock,
                    'sold' => $product->sold,
                    'active_holds' => $activeHolds,
                ]);
                throw new FlashSaleException('No availability', Response::HTTP_CONFLICT);
            }

            // Create hold
            $hold = Hold::create([
                'id' => Str::uuid()->toString(),
                'product_id' => $productId,
                'user_ref' => $userRef,
                'expires_at' => $now->copy()->addMinutes(self::HOLD_TTL_MINUTES),
            ]);

            $availableAfter = $available - 1;

            Log::info('Hold created successfully', [
                'hold_id' => $hold->id,
                'product_id' => $productId,
                'user_ref' => $userRef,
                'expires_at' => $hold->expires_at,
                'available_after' => $availableAfter,
            ]);

            return [
                'hold_id' => $hold->id,
                'expires_at' => $hold->expires_at->toISOString(),
                'product_id' => $productId,
                'available_after' => $availableAfter,
            ];
        });
    }

    /**
     * Release/cancel a hold
     */
    public function releaseHold(string $holdId, string $userRef): void
    {
        $hold = Hold::query()
            ->where('id', $holdId)
            ->where('user_ref', $userRef)
            ->firstOrFail();

        if ($hold->consumed_at !== null) {
            throw new FlashSaleException('Hold has already been consumed', Response::HTTP_FORBIDDEN);
        }

        if ($hold->expires_at->lt(now())) {
            throw new FlashSaleException('Hold has expired', Response::HTTP_GONE);
        }

        // Mark as consumed to release it (we could also delete, but keeping for audit)
        $hold->update(['consumed_at' => now()]);

        Log::info('Hold released', [
            'hold_id' => $holdId,
            'user_ref' => $userRef,
        ]);
    }

    /**
     * Validate if a hold is valid and not expired/consumed
     */
    public function validateHold(string $holdId, string $userRef): Hold
    {
        $hold = Hold::query()
            ->where('id', $holdId)
            ->where('user_ref', $userRef)
            ->firstOrFail();

        if ($hold->consumed_at !== null) {
            throw new FlashSaleException('Hold has already been consumed', Response::HTTP_GONE);
        }

        if ($hold->expires_at->lt(now())) {
            throw new FlashSaleException('Hold has expired', Response::HTTP_GONE);
        }

        return $hold;
    }

    /**
     * Get hold TTL in minutes
     */
    public static function getHoldTtlMinutes(): int
    {
        return self::HOLD_TTL_MINUTES;
    }
}

