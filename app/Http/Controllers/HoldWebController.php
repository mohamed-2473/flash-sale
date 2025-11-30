<?php

namespace App\Http\Controllers;

use App\Services\HoldService;
use Illuminate\Http\Request;

class HoldWebController extends Controller
{
    public function __construct(private HoldService $holdService)
    {
    }

    public function create()
    {
        return view('holds.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'user_ref' => 'required|string|max:255',
        ]);

        try {
            $result = $this->holdService->createHold(
                $request->input('product_id'),
                $request->input('user_ref')
            );

            return redirect()->route('home')
                ->with('success', 'Hold created successfully! Hold ID: ' . substr($result['hold_id'], 0, 8) . '... Expires at: ' . date('H:i:s', strtotime($result['expires_at'])));
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}

