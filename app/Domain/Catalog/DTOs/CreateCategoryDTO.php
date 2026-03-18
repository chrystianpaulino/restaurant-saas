<?php

namespace App\Domain\Catalog\DTOs;

use Illuminate\Support\Str;

final class CreateCategoryDTO
{
    public function __construct(
        public readonly int $tenantId,
        public readonly string $name,
        public readonly string $slug,
        public readonly string $description,
        public readonly bool $isActive = true,
        public readonly int $sortOrder = 0,
    ) {}

    public static function fromRequest(array $data, int $tenantId): self
    {
        return new self(
            tenantId: $tenantId,
            name: trim($data['name']),
            slug: $data['slug'] ?? Str::slug($data['name']),
            description: $data['description'] ?? '',
            isActive: (bool) ($data['is_active'] ?? true),
            sortOrder: (int) ($data['sort_order'] ?? 0),
        );
    }
}
