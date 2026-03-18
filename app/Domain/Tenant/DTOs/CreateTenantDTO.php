<?php

namespace App\Domain\Tenant\DTOs;

final class CreateTenantDTO
{
    public function __construct(
        public readonly string $name,
        public readonly string $slug,
        public readonly string $plan,
    ) {}
}
