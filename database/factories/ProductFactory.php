<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = $this->faker->words(3, true);

        return [
            'tenant_id'        => Tenant::factory(),
            'category_id'      => Category::factory(),
            'name'             => ucwords($name),
            'slug'             => Str::slug($name) . '-' . $this->faker->unique()->numberBetween(1, 9999),
            'description'      => $this->faker->sentence(),
            'price'            => $this->faker->randomFloat(2, 5, 100),
            'preparation_time' => $this->faker->numberBetween(5, 30),
            'is_available'     => true,
            'is_featured'      => false,
            'sort_order'       => $this->faker->numberBetween(0, 20),
        ];
    }

    public function unavailable(): static
    {
        return $this->state(['is_available' => false]);
    }
}
