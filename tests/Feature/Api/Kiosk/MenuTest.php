<?php

namespace Tests\Feature\Api\Kiosk;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Support\Helpers\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'menu-test-restaurant']);
        TenantContext::set($this->tenant);
    }

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    public function test_kiosk_can_fetch_menu(): void
    {
        $category = Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Pizzas',
            'is_active' => true,
        ]);

        Product::factory()->create([
            'tenant_id'    => $this->tenant->id,
            'category_id'  => $category->id,
            'name'         => 'Margherita',
            'price'        => 35.00,
            'is_available' => true,
        ]);

        Product::factory()->create([
            'tenant_id'    => $this->tenant->id,
            'category_id'  => $category->id,
            'name'         => 'Pepperoni',
            'price'        => 40.00,
            'is_available' => true,
        ]);

        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->getJson('/api/v1/kiosk/menu');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                    ],
                ],
            ]);

        $this->assertGreaterThanOrEqual(1, count($response->json('data')));
    }

    public function test_unavailable_products_excluded_from_menu(): void
    {
        $category = Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Desserts',
            'is_active' => true,
        ]);

        Product::factory()->create([
            'tenant_id'    => $this->tenant->id,
            'category_id'  => $category->id,
            'name'         => 'Available Cake',
            'is_available' => true,
        ]);

        Product::factory()->create([
            'tenant_id'    => $this->tenant->id,
            'category_id'  => $category->id,
            'name'         => 'Unavailable Pie',
            'is_available' => false,
        ]);

        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->getJson('/api/v1/kiosk/menu');

        $response->assertOk();

        $responseContent = $response->getContent();
        $this->assertStringContainsString('Available Cake', $responseContent);
        $this->assertStringNotContainsString('Unavailable Pie', $responseContent);
    }

    public function test_menu_only_shows_current_tenant_products(): void
    {
        $tenantB = Tenant::factory()->create(['slug' => 'other-place']);

        $categoryA = Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'My Category',
            'is_active' => true,
        ]);

        Product::factory()->create([
            'tenant_id'    => $this->tenant->id,
            'category_id'  => $categoryA->id,
            'name'         => 'My Product',
            'is_available' => true,
        ]);

        // Create category and product for tenant B, bypassing global scope
        TenantContext::clear();
        TenantContext::set($tenantB);

        $categoryB = Category::factory()->create([
            'tenant_id' => $tenantB->id,
            'name'      => 'Other Category',
            'is_active' => true,
        ]);

        Product::factory()->create([
            'tenant_id'    => $tenantB->id,
            'category_id'  => $categoryB->id,
            'name'         => 'Other Tenant Product',
            'is_available' => true,
        ]);

        // Switch back to tenant A context for the request
        TenantContext::clear();
        TenantContext::set($this->tenant);

        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->getJson('/api/v1/kiosk/menu');

        $response->assertOk();

        $responseContent = $response->getContent();
        $this->assertStringContainsString('My Product', $responseContent);
        $this->assertStringNotContainsString('Other Tenant Product', $responseContent);
    }

    public function test_inactive_categories_excluded_from_menu(): void
    {
        $activeCategory = Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Active Category',
            'is_active' => true,
        ]);

        $inactiveCategory = Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Inactive Category',
            'is_active' => false,
        ]);

        Product::factory()->create([
            'tenant_id'    => $this->tenant->id,
            'category_id'  => $activeCategory->id,
            'name'         => 'Visible Product',
            'is_available' => true,
        ]);

        Product::factory()->create([
            'tenant_id'    => $this->tenant->id,
            'category_id'  => $inactiveCategory->id,
            'name'         => 'Hidden Product',
            'is_available' => true,
        ]);

        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->getJson('/api/v1/kiosk/menu');

        $response->assertOk();

        $responseContent = $response->getContent();
        $this->assertStringContainsString('Active Category', $responseContent);
        $this->assertStringNotContainsString('Inactive Category', $responseContent);
    }

    public function test_empty_menu_returns_empty_data_array(): void
    {
        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->getJson('/api/v1/kiosk/menu');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
