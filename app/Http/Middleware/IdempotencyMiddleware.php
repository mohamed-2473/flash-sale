<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class IdempotencyMiddleware
{
    /**
     * Handle an incoming request.
     * 
     * This middleware ensures Idempotency-Key header is present for checkout requests.
     * The actual idempotency logic is handled in OrderService.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only apply to checkout endpoint
        if ($request->is('api/checkout') && $request->isMethod('POST')) {
            $idempotencyKey = $request->header('Idempotency-Key');

            if (!$idempotencyKey) {
                Log::warning('Checkout request missing Idempotency-Key header', [
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                return response()->json([
                    'error' => 'Idempotency-Key header is required for checkout requests',
                ], 400);
            }

            // Validate format (should be a valid UUID or string)
            if (strlen($idempotencyKey) < 10 || strlen($idempotencyKey) > 255) {
                return response()->json([
                    'error' => 'Idempotency-Key must be between 10 and 255 characters',
                ], 400);
            }
        }

        return $next($request);
    }
}

