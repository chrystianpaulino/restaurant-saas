<?php

namespace Database\Factories;

use App\Enums\TenantPlan;
use App\Enums\TenantStatus;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        return [
            'name'   => $this->faker->company(),
            'slug'   => $this->faker->unique()->slug(2),
            'plan'   => TenantPlan::Starter->value,
            'status' => TenantStatus::Active->value,
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => TenantStatus::Active->value]);
    }

    public function suspended(): static
    {
        return $this->state(['status' => TenantStatus::Suspended->value]);
    }
}
