<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Catalog\DTOs\CreateProductDTO;
use App\Domain\Catalog\DTOs\UpdateProductDTO;
use App\Domain\Catalog\Services\CatalogService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Support\Helpers\TenantContext;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(
        private CatalogService $catalog
    ) {}

    public function index(): JsonResponse
    {
        $products = Product::withoutGlobalScopes()
            ->where('tenant_id', TenantContext::getId())
            ->with('category')
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'data' => ProductResource::collection($products),
        ]);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $dto = CreateProductDTO::fromRequest(
            $request->validated(),
            TenantContext::getId(),
        );

        $product = $this->catalog->createProduct($dto);

        return response()->json(['data' => new ProductResource($product->load('category'))], 201);
    }

    public function show(int $id): JsonResponse
    {
        $product = Product::with('category')->find($id);
        abort_unless($product, 404, 'Product not found.');

        return response()->json(['data' => new ProductResource($product)]);
    }

    public function update(UpdateProductRequest $request, int $id): JsonResponse
    {
        $dto = UpdateProductDTO::fromRequest(
            $request->validated(),
            TenantContext::getId(),
            $id,
        );

        $updated = $this->catalog->updateProduct($id, $dto);

        return response()->json(['data' => new ProductResource($updated->load('category'))]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->catalog->deleteProduct($id);

        return response()->json(['message' => 'Product deleted.']);
    }
}
