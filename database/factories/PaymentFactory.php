<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'tenant_id'              => Tenant::factory(),
            'order_id'               => Order::factory(),
            'gateway'                => 'pix_mercadopago',
            'gateway_transaction_id' => null,
            'method'                 => PaymentMethod::Pix,
            'status'                 => PaymentStatus::Pending,
            'amount'                 => $this->faker->randomFloat(2, 10, 200),
            'gateway_response'       => null,
            'paid_at'                => null,
            'expires_at'             => now()->addMinutes(30),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => PaymentStatus::Pending]);
    }

    public function paid(): static
    {
        return $this->state([
            'status'                 => PaymentStatus::Paid,
            'paid_at'                => now(),
            'gateway_transaction_id' => 'MP-' . $this->faker->numerify('########'),
            'gateway_response'       => ['status' => 'approved', 'status_detail' => 'accredited'],
        ]);
    }

    public function failed(): static
    {
        return $this->state([
            'status'           => PaymentStatus::Failed,
            'gateway_response' => ['error' => 'payment_rejected', 'failed_at' => now()->toIso8601String()],
        ]);
    }
}
