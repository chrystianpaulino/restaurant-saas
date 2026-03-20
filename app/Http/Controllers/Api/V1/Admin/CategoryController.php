<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Catalog\DTOs\CreateCategoryDTO;
use App\Domain\Catalog\Services\CatalogService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Support\Helpers\TenantContext;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function __construct(
        private CatalogService $catalog
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => CategoryResource::collection(
                Category::withoutGlobalScopes()->where('tenant_id', TenantContext::getId())->orderBy('sort_order')->get()
            ),
        ]);
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $dto = CreateCategoryDTO::fromRequest(
            $request->validated(),
            TenantContext::getId(),
        );

        $category = $this->catalog->createCategory($dto);

        return response()->json(['data' => new CategoryResource($category)], 201);
    }

    public function show(int $id): JsonResponse
    {
        $category = Category::withoutGlobalScopes()->where('tenant_id', TenantContext::getId())->find($id);
        abort_unless($category, 404, 'Category not found.');

        return response()->json(['data' => new CategoryResource($category)]);
    }

    public function update(StoreCategoryRequest $request, int $id): JsonResponse
    {
        $data = $request->validated();
        $updated = $this->catalog->updateCategory($id, $data);

        return response()->json(['data' => new CategoryResource($updated)]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->catalog->deleteCategory($id);

        return response()->json(['message' => 'Category deleted.']);
    }
}
