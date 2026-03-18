<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureTenantIsActive;
use App\Models\Order;
use App\Models\Tenant;
use App\Support\Helpers\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    public function test_orders_are_scoped_to_current_tenant(): void
    {
        $tenantA = Tenant::factory()->create(['slug' => 'tenant-a']);
        $tenantB = Tenant::factory()->create(['slug' => 'tenant-b']);

        Order::withoutGlobalScopes()->create([
            'tenant_id'         => $tenantA->id,
            'public_identifier' => 'A-001',
            'customer_name'     => 'Alice',
            'order_type'        => 'dine_in',
            'status'            => 'pending',
            'total_amount'      => 50.00,
            'preparation_time'  => 15,
        ]);

        Order::withoutGlobalScopes()->create([
            'tenant_id'         => $tenantB->id,
            'public_identifier' => 'A-001',
            'customer_name'     => 'Bob',
            'order_type'        => 'takeaway',
            'status'            => 'pending',
            'total_amount'      => 30.00,
            'preparation_time'  => 10,
        ]);

        // With TenantA context
        TenantContext::set($tenantA);
        $orders = Order::all();

        $this->assertCount(1, $orders);
        $this->assertEquals('Alice', $orders->first()->customer_name);

        // Swap to TenantB context
        TenantContext::clear();
        TenantContext::set($tenantB);
        $orders = Order::all();

        $this->assertCount(1, $orders);
        $this->assertEquals('Bob', $orders->first()->customer_name);
    }

    public function test_creating_model_without_tenant_context_throws(): void
    {
        TenantContext::clear();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('without a tenant context');

        Order::create([
            'public_identifier' => 'A-001',
            'customer_name'     => 'Test',
            'order_type'        => 'dine_in',
            'status'            => 'pending',
            'total_amount'      => 10.00,
            'preparation_time'  => 5,
        ]);
    }

    public function test_suspended_tenant_returns_503_on_api_call(): void
    {
        $tenant = Tenant::factory()->suspended()->create(['slug' => 'suspended-rest']);
        TenantContext::set($tenant);

        $middleware = new EnsureTenantIsActive();
        $request    = \Illuminate\Http\Request::create('/test', 'GET');
        $request->headers->set('Accept', 'application/json');

        $response = $middleware->handle($request, fn () => response()->json(['ok' => true]));

        $this->assertEquals(503, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('message', $data);
    }

    public function test_tenant_a_cannot_see_tenant_b_orders_without_scope_bypass(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        // Create 3 orders for each tenant
        for ($i = 1; $i <= 3; $i++) {
            Order::withoutGlobalScopes()->create([
                'tenant_id'         => $tenantA->id,
                'public_identifier' => "A-00{$i}",
                'customer_name'     => "Customer A{$i}",
                'order_type'        => 'dine_in',
                'status'            => 'pending',
                'total_amount'      => 20.00,
                'preparation_time'  => 10,
            ]);
            Order::withoutGlobalScopes()->create([
                'tenant_id'         => $tenantB->id,
                'public_identifier' => "A-00{$i}",
                'customer_name'     => "Customer B{$i}",
                'order_type'        => 'dine_in',
                'status'            => 'pending',
                'total_amount'      => 20.00,
                'preparation_time'  => 10,
            ]);
        }

        TenantContext::set($tenantA);
        $orders = Order::all();

        $this->assertCount(3, $orders);
        $orders->each(fn ($o) => $this->assertEquals($tenantA->id, $o->tenant_id));
    }
}
