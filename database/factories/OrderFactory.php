<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'tenant_id'         => Tenant::factory(),
            'public_identifier' => strtoupper($this->faker->lexify('?')) . '-' . $this->faker->numerify('###'),
            'customer_name'     => $this->faker->firstName(),
            'order_type'        => $this->faker->randomElement([OrderType::DineIn->value, OrderType::Takeaway->value]),
            'status'            => OrderStatus::Pending->value,
            'total_amount'      => $this->faker->randomFloat(2, 10, 200),
            'preparation_time'  => $this->faker->numberBetween(5, 30),
        ];
    }

    public function inProgress(): static
    {
        return $this->state(['status' => OrderStatus::InProgress->value]);
    }

    public function ready(): static
    {
        return $this->state(['status' => OrderStatus::Ready->value]);
    }
}
