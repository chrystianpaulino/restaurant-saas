<?php

namespace Tests\Feature\Api\Kds;

use App\Domain\Order\Events\OrderStatusUpdated;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Helpers\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class KdsOrderStatusTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'pizza-place']);
        TenantContext::set($this->tenant);

        $this->staff = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role'      => 'staff',
        ]);
    }

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    private function createOrder(array $overrides = []): Order
    {
        return Order::withoutGlobalScopes()->create(array_merge([
            'tenant_id'         => $this->tenant->id,
            'public_identifier' => 'A-' . str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT),
            'customer_name'     => 'Test Customer',
            'order_type'        => 'dine_in',
            'status'            => 'pending',
            'total_amount'      => 50.00,
            'preparation_time'  => 15,
        ], $overrides));
    }

    public function test_staff_can_view_active_orders(): void
    {
        $pending    = $this->createOrder(['status' => 'pending', 'customer_name' => 'Alice']);
        $inProgress = $this->createOrder(['status' => 'in_progress', 'customer_name' => 'Bob']);
        $ready      = $this->createOrder(['status' => 'ready', 'customer_name' => 'Charlie']);
        $delivered  = $this->createOrder(['status' => 'delivered', 'customer_name' => 'Dave']);
        $cancelled  = $this->createOrder(['status' => 'cancelled', 'customer_name' => 'Eve']);

        $response = $this->actingAs($this->staff, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->getJson('/api/v1/kds/orders');

        $response->assertOk()
            ->assertJsonCount(3, 'data');

        $names = collect($response->json('data'))->pluck('customer_name')->all();
        $this->assertContains('Alice', $names);
        $this->assertContains('Bob', $names);
        $this->assertContains('Charlie', $names);
        $this->assertNotContains('Dave', $names);
        $this->assertNotContains('Eve', $names);
    }

    public function test_staff_can_start_order_preparation(): void
    {
        Event::fake([OrderStatusUpdated::class]);

        $order = $this->createOrder(['status' => 'pending']);

        $response = $this->actingAs($this->staff, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->patchJson("/api/v1/kds/orders/{$order->id}/status", [
                'status' => 'in_progress',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_staff_can_mark_order_ready(): void
    {
        Event::fake([OrderStatusUpdated::class]);

        $order = $this->createOrder(['status' => 'in_progress']);

        $response = $this->actingAs($this->staff, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->patchJson("/api/v1/kds/orders/{$order->id}/status", [
                'status' => 'ready',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'ready');

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'ready',
        ]);
    }

    public function test_invalid_status_transition_rejected(): void
    {
        $order = $this->createOrder(['status' => 'pending']);

        $response = $this->actingAs($this->staff, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->patchJson("/api/v1/kds/orders/{$order->id}/status", [
                'status' => 'ready',
            ]);

        $response->assertStatus(422);

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'pending',
        ]);
    }

    public function test_kds_only_shows_current_tenant_orders(): void
    {
        $tenantB = Tenant::factory()->create(['slug' => 'sushi-bar']);

        $this->createOrder(['customer_name' => 'Tenant A Customer', 'status' => 'pending']);

        Order::withoutGlobalScopes()->create([
            'tenant_id'         => $tenantB->id,
            'public_identifier' => 'B-001',
            'customer_name'     => 'Tenant B Customer',
            'order_type'        => 'takeaway',
            'status'            => 'pending',
            'total_amount'      => 30.00,
            'preparation_time'  => 10,
        ]);

        $response = $this->actingAs($this->staff, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->getJson('/api/v1/kds/orders');

        $response->assertOk()
            ->assertJsonCount(1, 'data');

        $names = collect($response->json('data'))->pluck('customer_name')->all();
        $this->assertContains('Tenant A Customer', $names);
        $this->assertNotContains('Tenant B Customer', $names);
    }

    public function test_order_status_updated_event_is_fired(): void
    {
        Event::fake([OrderStatusUpdated::class]);

        $order = $this->createOrder(['status' => 'pending']);

        $this->actingAs($this->staff, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->patchJson("/api/v1/kds/orders/{$order->id}/status", [
                'status' => 'in_progress',
            ]);

        Event::assertDispatched(OrderStatusUpdated::class, function (OrderStatusUpdated $event) use ($order) {
            return $event->order->id === $order->id
                && $event->previousStatus === 'pending'
                && $event->newStatus === 'in_progress';
        });
    }

    public function test_status_update_requires_valid_status_enum(): void
    {
        $order = $this->createOrder(['status' => 'pending']);

        $response = $this->actingAs($this->staff, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->patchJson("/api/v1/kds/orders/{$order->id}/status", [
                'status' => 'invalid_status',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_delivered_order_cannot_transition(): void
    {
        $order = $this->createOrder(['status' => 'delivered']);

        $response = $this->actingAs($this->staff, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->patchJson("/api/v1/kds/orders/{$order->id}/status", [
                'status' => 'in_progress',
            ]);

        $response->assertStatus(422);

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'delivered',
        ]);
    }

    public function test_cancelled_order_cannot_transition(): void
    {
        $order = $this->createOrder(['status' => 'cancelled']);

        $response = $this->actingAs($this->staff, 'sanctum')
            ->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class, \App\Http\Middleware\RoleMiddleware::class])
            ->patchJson("/api/v1/kds/orders/{$order->id}/status", [
                'status' => 'pending',
            ]);

        $response->assertStatus(422);

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'cancelled',
        ]);
    }
}
