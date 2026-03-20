<?php

namespace Tests\Feature\Api\Auth;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Helpers\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'test-restaurant']);
        TenantContext::set($this->tenant);
    }

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    private function tenantUrl(string $path): string
    {
        return "http://{$this->tenant->slug}.app.test{$path}";
    }

    public function test_staff_cannot_access_admin_product_routes(): void
    {
        $staffUser = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role'      => UserRole::Staff->value,
        ]);

        $response = $this->actingAs($staffUser)
            ->postJson($this->tenantUrl('/api/v1/admin/products'), [
                'name'  => 'Forbidden Product',
                'price' => 10.00,
            ]);

        $response->assertStatus(403);
    }

    public function test_manager_can_access_admin_routes(): void
    {
        $manager = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role'      => UserRole::Manager->value,
        ]);

        $response = $this->actingAs($manager)
            ->postJson($this->tenantUrl('/api/v1/admin/products'), [
                'name'  => 'Test Product',
                'price' => 10.00,
            ]);

        // Should NOT be 403 (Forbidden). Could be 201 (created) or 422 (validation)
        // depending on required fields, but the role check must pass.
        $this->assertNotEquals(403, $response->getStatusCode());
    }

    public function test_unauthenticated_request_to_kds_returns_401(): void
    {
        $response = $this->getJson($this->tenantUrl('/api/v1/kds/orders'));

        $response->assertStatus(401);
    }
}
