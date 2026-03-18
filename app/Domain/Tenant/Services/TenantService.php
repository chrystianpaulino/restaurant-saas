<?php

namespace App\Domain\Tenant\Services;

use App\Domain\Tenant\DTOs\CreateTenantDTO;
use App\Domain\Tenant\Repositories\TenantRepositoryInterface;
use App\Enums\TenantPlan;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class TenantService
{
    public function __construct(
        private TenantRepositoryInterface $tenants
    ) {}

    public function create(CreateTenantDTO $dto): Tenant
    {
        return $this->tenants->create([
            'name'   => $dto->name,
            'slug'   => $dto->slug,
            'plan'   => $dto->plan,
            'status' => TenantStatus::Active->value,
        ]);
    }

    /**
     * Provision a new tenant with an admin user.
     *
     * @return array{tenant: Tenant, initial_password: string}
     */
    public function provision(array $tenantData, array $adminData): array
    {
        $plainPassword = $adminData['password'];

        $tenant = DB::transaction(function () use ($tenantData, $adminData, $plainPassword) {
            $dto = new CreateTenantDTO(
                name: $tenantData['name'],
                slug: $tenantData['slug'],
                plan: $tenantData['plan'],
            );

            $tenant = $this->create($dto);

            // Set trial period for non-enterprise plans
            if ($tenant->plan !== TenantPlan::Enterprise) {
                $tenant->update(['trial_ends_at' => now()->addDays(14)]);
            }

            User::withoutGlobalScopes()->create([
                'tenant_id' => $tenant->id,
                'name'      => $adminData['name'],
                'email'     => $adminData['email'],
                'password'  => Hash::make($plainPassword),
                'role'      => UserRole::TenantAdmin,
            ]);

            return $tenant;
        });

        Log::info('Tenant provisioned', [
            'tenant_id'   => $tenant->id,
            'admin_email' => $adminData['email'],
        ]);

        return [
            'tenant'           => $tenant,
            'initial_password' => $plainPassword,
        ];
    }

    public function suspend(Tenant $tenant): Tenant
    {
        return $this->tenants->update($tenant, ['status' => TenantStatus::Suspended->value]);
    }

    public function activate(Tenant $tenant): Tenant
    {
        if ($tenant->status === TenantStatus::Cancelled) {
            throw new \DomainException('Cannot reactivate a cancelled tenant.');
        }

        return $this->tenants->update($tenant, ['status' => TenantStatus::Active->value]);
    }
}
