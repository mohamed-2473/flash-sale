<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\WebhookEventProcessed;
use App\Exceptions\FlashSaleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class PaymentService
{
    /**
     * Create a payment intent for an order
     */
    public function createPaymentIntent(Order $order, string $paymentMethod): array
    {
        // In a real implementation, this would call a payment provider API
        // For now, we'll create a mock payment intent
        $payment = Payment::create([
            'id' => Str::uuid()->toString(),
            'order_id' => $order->id,
            'provider' => $paymentMethod === 'stripe' ? 'stripe' : 'mock',
            'provider_payment_id' => 'pi_' . Str::random(24), // Mock payment intent ID
            'status' => 'requires_action',
            'amount' => $order->total_amount,
        ]);

        Log::info('Payment intent created', [
            'payment_id' => $payment->id,
            'order_id' => $order->id,
            'provider' => $payment->provider,
        ]);

        // Return mock response
        return [
            'client_secret' => $payment->provider_payment_id,
            'redirect_url' => null, // For 3D Secure or redirect flows
        ];
    }

    /**
     * Process payment webhook idempotently
     */
    public function processWebhook(array $payload, string $provider = 'stripe'): array
    {
        // Extract event ID from payload (structure depends on provider)
        $eventId = $payload['id'] ?? $payload['event_id'] ?? null;
        if (!$eventId) {
            throw new FlashSaleException('Event ID not found in webhook payload', Response::HTTP_BAD_REQUEST);
        }

        // Check if already processed (idempotency)
        $processed = WebhookEventProcessed::query()
            ->where('provider_event_id', $eventId)
            ->first();

        if ($processed) {
            Log::info('Webhook already processed - idempotent response', [
                'event_id' => $eventId,
                'processed_at' => $processed->processed_at,
            ]);
            return ['status' => 'already_processed', 'event_id' => $eventId];
        }

        // Verify webhook signature (mock for now - in production, verify provider signature)
        // $this->verifyWebhookSignature($payload, $signature, $provider);

        return DB::transaction(function () use ($payload, $eventId, $provider) {
            // Mark as processing
            WebhookEventProcessed::create([
                'provider_event_id' => $eventId,
                'payload_json' => $payload,
                'processed_at' => now(),
            ]);

            // Extract payment intent ID and status from payload
            $paymentIntentId = $payload['data']['object']['id'] ?? $payload['payment_intent_id'] ?? null;
            $status = $payload['data']['object']['status'] ?? $payload['status'] ?? null;
            $eventType = $payload['type'] ?? $payload['event_type'] ?? null;

            if (!$paymentIntentId) {
                Log::warning('Payment intent ID not found in webhook', [
                    'event_id' => $eventId,
                    'payload' => $payload,
                ]);
                return ['status' => 'ignored', 'event_id' => $eventId, 'reason' => 'no_payment_intent_id'];
            }

            // Find payment by provider_payment_id
            $payment = Payment::query()
                ->where('provider_payment_id', $paymentIntentId)
                ->first();

            if (!$payment) {
                Log::warning('Payment not found for webhook', [
                    'event_id' => $eventId,
                    'payment_intent_id' => $paymentIntentId,
                ]);
                // Payment might not exist yet (out-of-order delivery) - store for later processing
                return ['status' => 'payment_not_found', 'event_id' => $eventId];
            }

            // Update payment status
            if ($status === 'succeeded' || $eventType === 'payment_intent.succeeded') {
                $payment->update(['status' => 'succeeded']);
                $this->finalizeOrder($payment->order);
            } elseif ($status === 'failed' || $eventType === 'payment_intent.payment_failed') {
                $payment->update(['status' => 'failed']);
                $payment->order->update(['status' => 'failed']);
            }

            Log::info('Webhook processed successfully', [
                'event_id' => $eventId,
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'status' => $status,
            ]);

            return [
                'status' => 'processed',
                'event_id' => $eventId,
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
            ];
        });
    }

    /**
     * Finalize order after successful payment
     */
    private function finalizeOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            // Lock product to increment sold count safely
            $product = Product::query()
                ->where('id', $order->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Update order status
            $order->update(['status' => 'paid']);

            // Increment sold count (Option B: increment only on successful payment)
            $product->increment('sold');

            Log::info('Order finalized after payment', [
                'order_id' => $order->id,
                'product_id' => $product->id,
                'sold_count' => $product->sold,
            ]);
        });
    }

    /**
     * Verify webhook signature (mock implementation)
     */
    private function verifyWebhookSignature(array $payload, string $signature, string $provider): bool
    {
        // In production, implement actual signature verification
        // For Stripe: hash_hmac('sha256', $payload, $secret)
        // For other providers: follow their documentation
        return true; // Mock - always return true
    }
}

