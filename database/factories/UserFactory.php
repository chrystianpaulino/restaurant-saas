<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'tenant_id'         => null,
            'name'              => $this->faker->name(),
            'email'             => $this->faker->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'          => static::$password ??= Hash::make('password'),
            'role'              => UserRole::Staff->value,
            'remember_token'    => Str::random(10),
        ];
    }

    public function masterAdmin(): static
    {
        return $this->state(['role' => UserRole::MasterAdmin->value, 'tenant_id' => null]);
    }

    public function tenantAdmin(): static
    {
        return $this->state(['role' => UserRole::TenantAdmin->value]);
    }

    public function role(string $role): static
    {
        return $this->state(['role' => $role]);
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }
}
