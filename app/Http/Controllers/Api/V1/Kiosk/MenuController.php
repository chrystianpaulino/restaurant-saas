<?php

namespace App\Http\Controllers\Api\V1\Kiosk;

use App\Domain\Catalog\Services\MenuScheduleService;
use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Support\Helpers\TenantContext;
use Illuminate\Http\JsonResponse;

class MenuController extends Controller
{
    public function __construct(
        private readonly MenuScheduleService $scheduleService,
    ) {}

    public function index(): JsonResponse
    {
        $categories = Category::active()
            ->with(['products' => fn ($q) => $q->available()->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        // Apply schedule filtering to products in each category
        $categories->each(function (Category $category) {
            $category->setRelation(
                'products',
                $this->scheduleService->filterProductsBySchedule($category->products)
            );
        });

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

        $products = $this->scheduleService->filterProductsBySchedule($products);

        return response()->json([
            'data' => ProductResource::collection($products),
        ]);
    }
}
