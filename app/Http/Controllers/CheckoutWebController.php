<?php

namespace App\Http\Controllers;

use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CheckoutWebController extends Controller
{
    public function __construct(private OrderService $orderService)
    {
    }

    public function index()
    {
        return view('checkout.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'hold_id' => 'required|string|uuid|exists:holds,id',
            'user_ref' => 'required|string|max:255',
            'payment_method' => 'required|string|in:stripe,paypal,mock',
        ]);

        try {
            // Generate idempotency key
            $idempotencyKey = Str::uuid()->toString();
            
            $result = $this->orderService->checkout(
                $request->input('hold_id'),
                $request->input('user_ref'),
                $request->input('payment_method'),
                $idempotencyKey
            );

            return redirect()->route('home')
                ->with('success', 'Order created successfully! Order ID: ' . substr($result['order_id'], 0, 8) . '...');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}

