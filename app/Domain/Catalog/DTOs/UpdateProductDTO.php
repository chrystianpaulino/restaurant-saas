<?php

namespace App\Domain\Catalog\DTOs;

use Illuminate\Support\Str;

final class UpdateProductDTO
{
    public function __construct(
        public readonly int $tenantId,
        public readonly int $productId,
        public readonly ?int $categoryId = null,
        public readonly ?string $name = null,
        public readonly ?string $slug = null,
        public readonly ?string $description = null,
        public readonly ?string $price = null,
        public readonly ?int $preparationTime = null,
        public readonly ?bool $isAvailable = null,
        public readonly ?bool $isFeatured = null,
        public readonly ?int $sortOrder = null,
        public readonly ?string $imagePath = null,
    ) {}

    public static function fromRequest(array $data, int $tenantId, int $productId): self
    {
        return new self(
            tenantId: $tenantId,
            productId: $productId,
            categoryId: isset($data['category_id']) ? (int) $data['category_id'] : null,
            name: isset($data['name']) ? trim($data['name']) : null,
            slug: $data['slug'] ?? (isset($data['name']) ? Str::slug($data['name']) : null),
            description: $data['description'] ?? null,
            price: isset($data['price']) ? (string) $data['price'] : null,
            preparationTime: isset($data['preparation_time']) ? (int) $data['preparation_time'] : null,
            isAvailable: isset($data['is_available']) ? (bool) $data['is_available'] : null,
            isFeatured: isset($data['is_featured']) ? (bool) $data['is_featured'] : null,
            sortOrder: isset($data['sort_order']) ? (int) $data['sort_order'] : null,
            imagePath: $data['image_path'] ?? null,
        );
    }

    /**
     * Return only the non-null fields as an array suitable for Eloquent update.
     */
    public function toArray(): array
    {
        $fields = [
            'category_id'      => $this->categoryId,
            'name'             => $this->name,
            'slug'             => $this->slug,
            'description'      => $this->description,
            'price'            => $this->price,
            'preparation_time' => $this->preparationTime,
            'is_available'     => $this->isAvailable,
            'is_featured'      => $this->isFeatured,
            'sort_order'       => $this->sortOrder,
            'image_path'       => $this->imagePath,
        ];

        return array_filter($fields, fn ($value) => $value !== null);
    }
}
