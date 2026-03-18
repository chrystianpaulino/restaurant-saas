<?php

namespace App\Domain\Catalog\Services;

use App\Domain\Catalog\DTOs\CreateCategoryDTO;
use App\Domain\Catalog\DTOs\CreateProductDTO;
use App\Domain\Catalog\DTOs\UpdateProductDTO;
use App\Domain\Catalog\Repositories\CategoryRepositoryInterface;
use App\Domain\Catalog\Repositories\ProductRepositoryInterface;
use App\Models\Category;
use App\Models\Product;

class CatalogService
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private CategoryRepositoryInterface $categories,
    ) {}

    public function createProduct(CreateProductDTO $dto): Product
    {
        $category = $this->categories->findById($dto->categoryId);

        throw_unless(
            $category,
            \DomainException::class,
            "Category {$dto->categoryId} not found."
        );

        throw_unless(
            $category->tenant_id === $dto->tenantId,
            \DomainException::class,
            "Category {$dto->categoryId} does not belong to this tenant."
        );

        return $this->products->create([
            'tenant_id'        => $dto->tenantId,
            'category_id'      => $dto->categoryId,
            'name'             => $dto->name,
            'slug'             => $dto->slug,
            'description'      => $dto->description,
            'price'            => $dto->price,
            'preparation_time' => $dto->preparationTime,
            'is_available'     => $dto->isAvailable,
            'is_featured'      => $dto->isFeatured,
            'sort_order'       => $dto->sortOrder,
            'image_path'       => $dto->imagePath,
        ]);
    }

    public function updateProduct(int $productId, UpdateProductDTO $dto): Product
    {
        $product = $this->products->findById($productId);

        throw_unless($product, \DomainException::class, 'Product not found.');

        if ($dto->categoryId !== null) {
            $category = $this->categories->findById($dto->categoryId);

            throw_unless(
                $category,
                \DomainException::class,
                "Category {$dto->categoryId} not found."
            );

            throw_unless(
                $category->tenant_id === $dto->tenantId,
                \DomainException::class,
                "Category {$dto->categoryId} does not belong to this tenant."
            );
        }

        return $this->products->update($product, $dto->toArray());
    }

    public function deleteProduct(int $productId): void
    {
        $product = $this->products->findById($productId);

        throw_unless($product, \DomainException::class, 'Product not found.');

        $this->products->delete($product);
    }

    public function createCategory(CreateCategoryDTO $dto): Category
    {
        return $this->categories->create([
            'tenant_id'   => $dto->tenantId,
            'name'        => $dto->name,
            'slug'        => $dto->slug,
            'description' => $dto->description,
            'is_active'   => $dto->isActive,
            'sort_order'  => $dto->sortOrder,
        ]);
    }

    public function updateCategory(int $categoryId, array $data): Category
    {
        $category = $this->categories->findById($categoryId);

        throw_unless($category, \DomainException::class, 'Category not found.');

        return $this->categories->update($category, $data);
    }

    public function deleteCategory(int $categoryId): void
    {
        $category = $this->categories->findById($categoryId);

        throw_unless($category, \DomainException::class, 'Category not found.');

        $this->categories->delete($category);
    }
}
