<?php

namespace App\Domain\Tenant\Repositories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;

interface TenantRepositoryInterface
{
    public function findBySlug(string $slug): ?Tenant;
    public function findById(int $id): ?Tenant;
    public function create(array $data): Tenant;
    public function update(Tenant $tenant, array $data): Tenant;
    public function all(): Collection;
}
