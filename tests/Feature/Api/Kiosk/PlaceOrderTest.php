<?php

namespace Tests\Feature\Api\Kiosk;

use App\Domain\Order\Events\OrderCreated;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Support\Helpers\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PlaceOrderTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'burger-house']);
        TenantContext::set($this->tenant);

        $this->category = Category::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Burgers',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    private function createProduct(array $overrides = []): Product
    {
        return Product::factory()->create(array_merge([
            'tenant_id'   => $this->tenant->id,
            'category_id' => $this->category->id,
        ], $overrides));
    }

    private function validOrderPayload(array $items): array
    {
        return [
            'customer_name' => 'John Doe',
            'order_type'    => 'dine_in',
            'items'         => $items,
        ];
    }

    public function test_kiosk_can_place_order_successfully(): void
    {
        Event::fake([OrderCreated::class]);

        $productA = $this->createProduct(['name' => 'Classic Burger', 'price' => 25.50, 'preparation_time' => 10]);
        $productB = $this->createProduct(['name' => 'Fries', 'price' => 12.00, 'preparation_time' => 5]);

        $payload = $this->validOrderPayload([
            ['product_id' => $productA->id, 'quantity' => 2],
            ['product_id' => $productB->id, 'quantity' => 1],
        ]);

        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->postJson('/api/v1/kiosk/orders', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Order placed successfully.')
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'public_identifier',
                    'customer_name',
                    'status',
                    'total_amount',
                    'preparation_time',
                    'items',
                ],
            ]);

        $this->assertDatabaseHas('orders', [
            'tenant_id'     => $this->tenant->id,
            'customer_name' => 'John Doe',
            'total_amount'  => '63.00',
            'status'        => 'pending',
        ]);

        $order = Order::first();
        $this->assertEquals(10, $order->preparation_time);
    }

    public function test_place_order_fails_with_unavailable_product(): void
    {
        $unavailable = $this->createProduct([
            'name'         => 'Seasonal Burger',
            'price'        => 30.00,
            'is_available' => false,
        ]);

        $payload = $this->validOrderPayload([
            ['product_id' => $unavailable->id, 'quantity' => 1],
        ]);

        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->postJson('/api/v1/kiosk/orders', $payload);

        $response->assertStatus(422);

        $this->assertDatabaseMissing('orders', [
            'tenant_id'     => $this->tenant->id,
            'customer_name' => 'John Doe',
        ]);
    }

    public function test_place_order_creates_order_items_with_snapshots(): void
    {
        Event::fake([OrderCreated::class]);

        $product = $this->createProduct([
            'name'             => 'Wagyu Burger',
            'price'            => 45.90,
            'preparation_time' => 15,
        ]);

        $payload = $this->validOrderPayload([
            ['product_id' => $product->id, 'quantity' => 3, 'notes' => 'No onions'],
        ]);

        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->postJson('/api/v1/kiosk/orders', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('order_items', [
            'product_id'       => $product->id,
            'product_name'     => 'Wagyu Burger',
            'unit_price'       => '45.90',
            'quantity'         => 3,
            'subtotal'         => '137.70',
            'preparation_time' => 15,
            'notes'            => 'No onions',
        ]);
    }

    public function test_place_order_requires_customer_name(): void
    {
        $product = $this->createProduct(['price' => 10.00]);

        $payload = [
            'order_type' => 'dine_in',
            'items'      => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ];

        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->postJson('/api/v1/kiosk/orders', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['customer_name']);
    }

    public function test_preparation_time_is_max_of_items(): void
    {
        Event::fake([OrderCreated::class]);

        $p1 = $this->createProduct(['name' => 'Item A', 'price' => 10.00, 'preparation_time' => 5]);
        $p2 = $this->createProduct(['name' => 'Item B', 'price' => 15.00, 'preparation_time' => 10]);
        $p3 = $this->createProduct(['name' => 'Item C', 'price' => 8.00, 'preparation_time' => 3]);

        $payload = $this->validOrderPayload([
            ['product_id' => $p1->id, 'quantity' => 1],
            ['product_id' => $p2->id, 'quantity' => 1],
            ['product_id' => $p3->id, 'quantity' => 1],
        ]);

        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->postJson('/api/v1/kiosk/orders', $payload);

        $response->assertStatus(201);

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals(10, $order->preparation_time);
    }

    public function test_place_order_fires_order_created_event(): void
    {
        Event::fake([OrderCreated::class]);

        $product = $this->createProduct(['price' => 20.00, 'preparation_time' => 7]);

        $payload = $this->validOrderPayload([
            ['product_id' => $product->id, 'quantity' => 1],
        ]);

        $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->postJson('/api/v1/kiosk/orders', $payload);

        Event::assertDispatched(OrderCreated::class, function (OrderCreated $event) {
            return $event->order->customer_name === 'John Doe'
                && $event->order->status->value === 'pending';
        });
    }

    public function test_place_order_requires_at_least_one_item(): void
    {
        $payload = $this->validOrderPayload([]);

        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->postJson('/api/v1/kiosk/orders', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    public function test_place_order_rejects_invalid_order_type(): void
    {
        $product = $this->createProduct(['price' => 10.00]);

        $payload = [
            'customer_name' => 'Jane Doe',
            'order_type'    => 'delivery',
            'items'         => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ];

        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->postJson('/api/v1/kiosk/orders', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['order_type']);
    }

    public function test_place_order_rejects_quantity_exceeding_max(): void
    {
        $product = $this->createProduct(['price' => 10.00]);

        $payload = $this->validOrderPayload([
            ['product_id' => $product->id, 'quantity' => 21],
        ]);

        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->postJson('/api/v1/kiosk/orders', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity']);
    }

    public function test_place_order_rejects_nonexistent_product(): void
    {
        $payload = $this->validOrderPayload([
            ['product_id' => 99999, 'quantity' => 1],
        ]);

        $response = $this->withoutMiddleware([\App\Http\Middleware\ResolveTenant::class, \App\Http\Middleware\EnsureTenantIsActive::class])
            ->postJson('/api/v1/kiosk/orders', $payload);

        $response->assertStatus(422);

        $this->assertDatabaseCount('orders', 0);
    }
}
