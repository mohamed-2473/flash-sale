<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Hold;
use App\Models\IdempotencyKey;
use App\Exceptions\FlashSaleException;
use App\Services\HoldService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class OrderService
{
    public function __construct(
        private HoldService $holdService,
        private PaymentService $paymentService
    ) {
    }

    /**
     * Create order from hold with idempotency support
     */
    public function checkout(string $holdId, string $userRef, string $paymentMethod, ?string $idempotencyKey = null): array
    {
        // Handle idempotency
        if ($idempotencyKey) {
            $cachedResponse = $this->getCachedResponse($idempotencyKey, 'checkout');
            if ($cachedResponse !== null) {
                Log::info('Idempotent checkout request - returning cached response', [
                    'idempotency_key' => $idempotencyKey,
                    'hold_id' => $holdId,
                ]);
                return $cachedResponse;
            }
        }

        return DB::transaction(function () use ($holdId, $userRef, $paymentMethod, $idempotencyKey) {
            // Validate hold
            $hold = $this->holdService->validateHold($holdId, $userRef);

            // Lock product and verify availability
            $product = Product::query()
                ->where('id', $hold->product_id)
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

            // Check if hold is still valid (double-check after lock)
            if ($hold->consumed_at !== null) {
                throw new FlashSaleException('Hold has already been consumed', Response::HTTP_GONE);
            }

            // Check if order already exists for this hold
            $existingOrder = Order::query()->where('hold_id', $holdId)->first();
            if ($existingOrder) {
                // Return existing order info
                $payment = $existingOrder->payment;
                return [
                    'order_id' => $existingOrder->id,
                    'status' => $existingOrder->status,
                    'payment_client_secret' => $payment?->provider_payment_id ?? null,
                ];
            }

            // Create order
            $order = Order::create([
                'id' => Str::uuid()->toString(),
                'product_id' => $hold->product_id,
                'hold_id' => $holdId,
                'user_ref' => $userRef,
                'status' => 'pending',
                'total_amount' => $product->stock > 0 ? 99.99 : 0, // Mock price, should come from product
            ]);

            // Mark hold as consumed
            $hold->update(['consumed_at' => $now]);

            // Create payment intent
            $paymentIntent = $this->paymentService->createPaymentIntent($order, $paymentMethod);

            $response = [
                'order_id' => $order->id,
                'payment_client_secret' => $paymentIntent['client_secret'] ?? null,
                'redirect_url' => $paymentIntent['redirect_url'] ?? null,
            ];

            // Cache response for idempotency
            if ($idempotencyKey) {
                $this->cacheResponse($idempotencyKey, 'checkout', $response);
            }

            Log::info('Order created from hold', [
                'order_id' => $order->id,
                'hold_id' => $holdId,
                'user_ref' => $userRef,
                'idempotency_key' => $idempotencyKey,
            ]);

            return $response;
        });
    }

    /**
     * Get cached idempotent response
     */
    private function getCachedResponse(string $key, string $scope): ?array
    {
        // Try cache first (fast path)
        $cacheKey = "idempotency:{$scope}:{$key}";
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        // Fallback to database
        $idempotencyKey = IdempotencyKey::query()
            ->where('key', $key)
            ->where('scope', $scope)
            ->first();

        if ($idempotencyKey && $idempotencyKey->response_json) {
            // Cache it for future requests
            Cache::put($cacheKey, $idempotencyKey->response_json, now()->addHours(24));
            return $idempotencyKey->response_json;
        }

        return null;
    }

    /**
     * Cache idempotent response
     */
    private function cacheResponse(string $key, string $scope, array $response): void
    {
        $cacheKey = "idempotency:{$scope}:{$key}";
        
        // Store in cache
        Cache::put($cacheKey, $response, now()->addHours(24));

        // Store in database for persistence
        IdempotencyKey::updateOrCreate(
            [
                'key' => $key,
                'scope' => $scope,
            ],
            [
                'id' => Str::uuid()->toString(),
                'response_json' => $response,
            ]
        );
    }
}

