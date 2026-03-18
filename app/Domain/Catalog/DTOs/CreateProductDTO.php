<?php

namespace App\Domain\Catalog\DTOs;

use Illuminate\Support\Str;

final class CreateProductDTO
{
    public function __construct(
        public readonly int $tenantId,
        public readonly int $categoryId,
        public readonly string $name,
        public readonly string $slug,
        public readonly string $description,
        public readonly string $price,
        public readonly int $preparationTime,
        public readonly bool $isAvailable = true,
        public readonly bool $isFeatured = false,
        public readonly int $sortOrder = 0,
        public readonly ?string $imagePath = null,
    ) {}

    public static function fromRequest(array $data, int $tenantId): self
    {
        return new self(
            tenantId: $tenantId,
            categoryId: (int) $data['category_id'],
            name: trim($data['name']),
            slug: $data['slug'] ?? Str::slug($data['name']),
            description: $data['description'] ?? '',
            price: (string) $data['price'],
            preparationTime: (int) $data['preparation_time'],
            isAvailable: (bool) ($data['is_available'] ?? true),
            isFeatured: (bool) ($data['is_featured'] ?? false),
            sortOrder: (int) ($data['sort_order'] ?? 0),
            imagePath: $data['image_path'] ?? null,
        );
    }
}
