<?php

namespace App\Http\Controllers;

use App\Http\Requests\WebhookRequest;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function __construct(private PaymentService $paymentService)
    {
    }

    /**
     * Process payment webhook
     */
    public function payment(Request $request)
    {
        try {
            $payload = $request->all();
            $provider = $request->header('X-Provider', 'stripe');

            $result = $this->paymentService->processWebhook($payload, $provider);

            // Always return 200 for webhooks (even if already processed)
            return response()->json($result, Response::HTTP_OK);
        } catch (\Exception $e) {
            Log::error('Webhook processing failed', [
                'error' => $e->getMessage(),
                'payload' => $request->all(),
            ]);

            // Return 200 even on error to prevent provider retries for non-retryable errors
            // In production, you might want to return 4xx for signature verification failures
            return response()->json([
                'error' => $e->getMessage(),
            ], Response::HTTP_OK);
        }
    }
}

