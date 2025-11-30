<?php

namespace App\Http\Controllers;

use App\Services\ProductService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct(private ProductService $productService)
    {
    }

    public function index()
    {
        try {
            $productId = 1; // Assuming product ID 1
            $status = $this->productService->getStatus($productId);
            
            return view('home', compact('status'));
        } catch (\Exception $e) {
            return redirect()->route('home')->with('error', 'Failed to load product status: ' . $e->getMessage());
        }
    }
}

