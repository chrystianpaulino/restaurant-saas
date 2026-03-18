<?php

namespace App\Http\Controllers\Api\V1\Kiosk;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class MenuController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::active()
            ->with(['products' => fn ($q) => $q->available()->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'data' => CategoryResource::collection($categories),
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = Category::active()->orderBy('sort_order')->get();

        return response()->json([
            'data' => CategoryResource::collection($categories),
        ]);
    }

    public function products(int $categoryId): JsonResponse
    {
        $products = Product::available()
            ->where('category_id', $categoryId)
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'data' => ProductResource::collection($products),
        ]);
    }
}
