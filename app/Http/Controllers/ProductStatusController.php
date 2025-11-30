<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ProductService;
use Symfony\Component\HttpFoundation\Response;

class ProductStatusController extends Controller
{
    public function __construct(private ProductService $productService)
    {
    }

    public function show(int $id)
    {
        $status = $this->productService->getStatus($id);
        return response()->json($status, Response::HTTP_OK);
    }
}
