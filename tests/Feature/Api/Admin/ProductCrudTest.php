<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Helpers\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'admin-restaurant']);
        TenantContext::set($this->tenant);

        $this->admin = User::factory()->tenantAdmin()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $this->category = Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Main Dishes',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    public function test_admin_can_create_product(): void
    {
        $payload = [
            'category_id'      => $this->category->id,
            'name'             => 'Grilled Salmon',
            'description'      => 'Fresh Atlantic salmon',
            'price'            => 42.90,
            'preparation_time' => 20,
            'is_available'     => true,
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->postJson('/api/v1/admin/products', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Grilled Salmon');

        $this->assertDatabaseHas('products', [
            'tenant_id'        => $this->tenant->id,
            'name'             => 'Grilled Salmon',
            'price'            => '42.90',
            'preparation_time' => 20,
        ]);
    }

    public function test_admin_can_update_product(): void
    {
        $product = Product::factory()->create([
            'tenant_id'   => $this->tenant->id,
            'category_id' => $this->category->id,
            'name'        => 'Old Name',
            'price'       => 30.00,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->putJson("/api/v1/admin/products/{$product->id}", [
                'name'  => 'Updated Name',
                'price' => 35.50,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Updated Name');

        $this->assertDatabaseHas('products', [
            'id'    => $product->id,
            'name'  => 'Updated Name',
            'price' => '35.50',
        ]);
    }

    public function test_admin_can_delete_product(): void
    {
        $product = Product::factory()->create([
            'tenant_id'   => $this->tenant->id,
            'category_id' => $this->category->id,
            'name'        => 'To Be Deleted',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->deleteJson("/api/v1/admin/products/{$product->id}");

        $response->assertOk()
            ->assertJsonPath('message', 'Product deleted.');

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_admin_cannot_access_other_tenant_products(): void
    {
        $tenantB = Tenant::factory()->create(['slug' => 'other-restaurant']);
        $categoryB = Category::factory()->create([
            'tenant_id' => $tenantB->id,
            'name'      => 'Other Category',
        ]);
        $otherProduct = Product::factory()->create([
            'tenant_id'   => $tenantB->id,
            'category_id' => $categoryB->id,
            'name'        => 'Other Tenant Product',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->getJson("/api/v1/admin/products/{$otherProduct->id}");

        $response->assertStatus(404);
    }

    public function test_product_requires_valid_price(): void
    {
        $payload = [
            'category_id'      => $this->category->id,
            'name'             => 'Negative Price Item',
            'price'            => -5.00,
            'preparation_time' => 10,
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->postJson('/api/v1/admin/products', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['price']);
    }

    public function test_product_requires_preparation_time(): void
    {
        $payload = [
            'category_id' => $this->category->id,
            'name'        => 'No Prep Time Item',
            'price'       => 15.00,
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->postJson('/api/v1/admin/products', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['preparation_time']);
    }

    public function test_product_requires_name(): void
    {
        $payload = [
            'category_id'      => $this->category->id,
            'price'            => 15.00,
            'preparation_time' => 10,
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->postJson('/api/v1/admin/products', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_product_requires_category_id(): void
    {
        $payload = [
            'name'             => 'No Category Product',
            'price'            => 15.00,
            'preparation_time' => 10,
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->postJson('/api/v1/admin/products', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_product_rejects_zero_price(): void
    {
        $payload = [
            'category_id'      => $this->category->id,
            'name'             => 'Free Item',
            'price'            => 0,
            'preparation_time' => 10,
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->postJson('/api/v1/admin/products', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['price']);
    }

    public function test_product_rejects_preparation_time_exceeding_max(): void
    {
        $payload = [
            'category_id'      => $this->category->id,
            'name'             => 'Slow Item',
            'price'            => 15.00,
            'preparation_time' => 121,
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->postJson('/api/v1/admin/products', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['preparation_time']);
    }
}
