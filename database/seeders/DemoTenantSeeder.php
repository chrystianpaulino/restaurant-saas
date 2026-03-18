<?php

namespace Database\Seeders;

use App\Enums\TenantPlan;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Helpers\TenantContext;
use Illuminate\Database\Seeder;

class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::firstOrCreate(
            ['slug' => 'demo'],
            [
                'name'   => 'Demo Restaurant',
                'plan'   => TenantPlan::Professional->value,
                'status' => TenantStatus::Active->value,
            ]
        );

        TenantContext::set($tenant);

        User::firstOrCreate(
            ['email' => 'owner@demo.app.test'],
            [
                'tenant_id' => $tenant->id,
                'name'      => 'Demo Owner',
                'password'  => bcrypt('password'),
                'role'      => UserRole::TenantAdmin->value,
            ]
        );

        $burgers = Category::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'burgers'],
            ['name' => 'Burgers', 'sort_order' => 1, 'is_active' => true]
        );

        $drinks = Category::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'drinks'],
            ['name' => 'Drinks', 'sort_order' => 2, 'is_active' => true]
        );

        $products = [
            [
                'category_id'      => $burgers->id,
                'name'             => 'Classic Burger',
                'slug'             => 'classic-burger',
                'description'      => 'Beef patty with lettuce, tomato, and cheese',
                'price'            => 25.90,
                'preparation_time' => 15,
                'is_available'     => true,
            ],
            [
                'category_id'      => $burgers->id,
                'name'             => 'Double Smash Burger',
                'slug'             => 'double-smash-burger',
                'description'      => 'Two smash patties, special sauce, pickles',
                'price'            => 34.90,
                'preparation_time' => 20,
                'is_available'     => true,
                'is_featured'      => true,
            ],
            [
                'category_id'      => $drinks->id,
                'name'             => 'Craft Cola',
                'slug'             => 'craft-cola',
                'description'      => 'House-made cola with natural flavors',
                'price'            => 8.90,
                'preparation_time' => 2,
                'is_available'     => true,
            ],
            [
                'category_id'      => $drinks->id,
                'name'             => 'Fresh Lemonade',
                'slug'             => 'fresh-lemonade',
                'description'      => 'Freshly squeezed lemonade with mint',
                'price'            => 10.90,
                'preparation_time' => 5,
                'is_available'     => true,
            ],
        ];

        foreach ($products as $data) {
            Product::withoutGlobalScopes()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $data['slug']],
                array_merge($data, ['tenant_id' => $tenant->id])
            );
        }

        TenantContext::clear();
    }
}
