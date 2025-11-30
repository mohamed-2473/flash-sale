<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateHoldRequest;
use App\Services\HoldService;
use App\Exceptions\FlashSaleException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class HoldController extends Controller
{
    public function __construct(private HoldService $holdService)
    {
    }

    /**
     * Create a hold
     */
    public function store(CreateHoldRequest $request)
    {
        try {
            $data = $this->holdService->createHold(
                $request->input('product_id'),
                $request->input('user_ref')
            );

            return response()->json($data, Response::HTTP_CREATED);
        } catch (FlashSaleException $e) {
            Log::warning('Hold creation failed', [
                'error' => $e->getMessage(),
                'product_id' => $request->input('product_id'),
                'user_ref' => $request->input('user_ref'),
            ]);

            return response()->json([
                'error' => $e->getMessage(),
            ], $e->getStatusCode());
        } catch (\Exception $e) {
            Log::error('Hold creation failed', [
                'error' => $e->getMessage(),
                'product_id' => $request->input('product_id'),
                'user_ref' => $request->input('user_ref'),
            ]);

            return response()->json([
                'error' => 'An error occurred while creating the hold',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Release/cancel a hold
     */
    public function destroy(string $holdId, Request $request)
    {
        try {
            $userRef = $request->input('user_ref');
            if (!$userRef) {
                return response()->json([
                    'error' => 'user_ref is required',
                ], Response::HTTP_BAD_REQUEST);
            }

            $this->holdService->releaseHold($holdId, $userRef);

            return response()->json([
                'message' => 'Hold released successfully',
            ], Response::HTTP_OK);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'error' => 'Hold not found',
            ], Response::HTTP_NOT_FOUND);
        } catch (FlashSaleException $e) {
            Log::warning('Hold release failed', [
                'error' => $e->getMessage(),
                'hold_id' => $holdId,
                'user_ref' => $request->input('user_ref'),
            ]);

            return response()->json([
                'error' => $e->getMessage(),
            ], $e->getStatusCode());
        } catch (\Exception $e) {
            Log::error('Hold release failed', [
                'error' => $e->getMessage(),
                'hold_id' => $holdId,
                'user_ref' => $request->input('user_ref'),
            ]);

            return response()->json([
                'error' => 'An error occurred while releasing the hold',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}

