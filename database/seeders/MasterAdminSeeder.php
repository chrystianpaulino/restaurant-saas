<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class MasterAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@restaurant-saas.com'],
            [
                'name'      => 'Master Admin',
                'password'  => bcrypt('password'),
                'role'      => UserRole::MasterAdmin->value,
                'tenant_id' => null,
            ]
        );
    }
}
