<?php

namespace Tests\Feature\Api\Master;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Helpers\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    public function test_master_admin_can_login(): void
    {
        User::factory()->masterAdmin()->create([
            'email' => 'master@admin.com',
        ]);

        $response = $this->postJson('/api/v1/auth/master-login', [
            'email'    => 'master@admin.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email', 'role', 'tenant_id'],
            ])
            ->assertJsonPath('user.email', 'master@admin.com')
            ->assertJsonPath('user.role', UserRole::MasterAdmin->value)
            ->assertJsonPath('user.tenant_id', null);
    }

    public function test_master_login_fails_with_wrong_credentials(): void
    {
        User::factory()->masterAdmin()->create([
            'email' => 'master@admin.com',
        ]);

        $response = $this->postJson('/api/v1/auth/master-login', [
            'email'    => 'master@admin.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_tenant_admin_cannot_use_master_login(): void
    {
        $tenant = Tenant::factory()->create(['slug' => 'some-restaurant']);

        User::factory()->tenantAdmin()->create([
            'tenant_id' => $tenant->id,
            'email'     => 'admin@restaurant.com',
        ]);

        $response = $this->postJson('/api/v1/auth/master-login', [
            'email'    => 'admin@restaurant.com',
            'password' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }
}
