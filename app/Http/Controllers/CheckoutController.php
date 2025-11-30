<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Services\OrderService;
use App\Exceptions\FlashSaleException;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    public function __construct(private OrderService $orderService)
    {
    }

    /**
     * Create order from hold
     */
    public function store(CheckoutRequest $request)
    {
        try {
            $idempotencyKey = $request->header('Idempotency-Key');

            $data = $this->orderService->checkout(
                $request->input('hold_id'),
                $request->input('user_ref'),
                $request->input('payment_method'),
                $idempotencyKey
            );

            return response()->json($data, Response::HTTP_CREATED);
        } catch (FlashSaleException $e) {
            Log::warning('Checkout failed', [
                'error' => $e->getMessage(),
                'hold_id' => $request->input('hold_id'),
                'user_ref' => $request->input('user_ref'),
                'idempotency_key' => $request->header('Idempotency-Key'),
            ]);

            return response()->json([
                'error' => $e->getMessage(),
            ], $e->getStatusCode());
        } catch (\Exception $e) {
            Log::error('Checkout failed', [
                'error' => $e->getMessage(),
                'hold_id' => $request->input('hold_id'),
                'user_ref' => $request->input('user_ref'),
                'idempotency_key' => $request->header('Idempotency-Key'),
            ]);

            return response()->json([
                'error' => 'An error occurred during checkout',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}

