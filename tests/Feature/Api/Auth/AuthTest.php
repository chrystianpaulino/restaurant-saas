<?php

namespace Tests\Feature\Api\Auth;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Helpers\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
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

    public function test_tenant_user_can_login(): void
    {
        $user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'email'     => 'staff@test.com',
            'role'      => UserRole::Staff->value,
        ]);

        $response = $this->postJson($this->tenantUrl('/api/v1/auth/login'), [
            'email'    => 'staff@test.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email', 'role', 'tenant_id'],
            ])
            ->assertJsonPath('user.email', 'staff@test.com')
            ->assertJsonPath('user.tenant_id', $this->tenant->id);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'email'     => 'staff@test.com',
            'role'      => UserRole::Staff->value,
        ]);

        $response = $this->postJson($this->tenantUrl('/api/v1/auth/login'), [
            'email'    => 'staff@test.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_fails_for_user_of_different_tenant(): void
    {
        $tenantB = Tenant::factory()->create(['slug' => 'other-restaurant']);

        User::factory()->create([
            'tenant_id' => $tenantB->id,
            'email'     => 'other@test.com',
            'role'      => UserRole::Staff->value,
        ]);

        // Request comes from tenantA subdomain, but user belongs to tenantB
        $response = $this->postJson($this->tenantUrl('/api/v1/auth/login'), [
            'email'    => 'other@test.com',
            'password' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_authenticated_user_can_get_their_profile(): void
    {
        $user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'email'     => 'staff@test.com',
            'role'      => UserRole::Staff->value,
        ]);

        $response = $this->actingAs($user)
            ->getJson($this->tenantUrl('/api/v1/auth/me'));

        $response->assertStatus(200)
            ->assertJsonPath('email', 'staff@test.com')
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('role', UserRole::Staff->value);
    }

    public function test_unauthenticated_request_to_protected_route_returns_401(): void
    {
        $response = $this->getJson($this->tenantUrl('/api/v1/auth/me'));

        $response->assertStatus(401);
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role'      => UserRole::Staff->value,
        ]);

        // Create a real Sanctum token
        $token = $user->createToken('auth-token')->plainTextToken;

        $response = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->postJson($this->tenantUrl('/api/v1/auth/logout'));

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Logged out successfully.');

        // Verify token was deleted
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
