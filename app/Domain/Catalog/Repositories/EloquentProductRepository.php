<?php

namespace App\Domain\Catalog\Repositories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

class EloquentProductRepository implements ProductRepositoryInterface
{
    public function all(): Collection
    {
        return Product::available()->with('category')->orderBy('sort_order')->get();
    }

    public function findById(int $id): ?Product
    {
        return Product::find($id);
    }

    public function findManyByIds(array $ids): Collection
    {
        return Product::whereIn('id', $ids)->get();
    }

    public function create(array $data): Product
    {
        return Product::create($data);
    }

    public function update(Product $product, array $data): Product
    {
        $product->update($data);

        return $product->fresh();
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }
}
