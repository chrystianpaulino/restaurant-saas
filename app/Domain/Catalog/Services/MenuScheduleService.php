<?php

namespace App\Domain\Catalog\Services;

use App\Models\MenuSchedule;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class MenuScheduleService
{
    /**
     * Returns an array of product IDs that are available for the current day/time.
     *
     * If no active schedules exist for any product in the tenant, returns null
     * as an optimization signal: the caller can skip schedule filtering entirely.
     *
     * Products that have NO schedule entries are considered always available.
     * Products that DO have schedule entries are only available when at least
     * one of their schedules matches the current day and time.
     */
    public function getAvailableProductIds(int $tenantId): ?array
    {
        $now       = Carbon::now();
        $dayOfWeek = (int) $now->dayOfWeek; // 0=Sun..6=Sat
        $currentTime = $now->format('H:i:s');

        // Fetch all active product schedules for this tenant
        $schedules = MenuSchedule::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->where('schedulable_type', (new Product())->getMorphClass())
            ->get();

        // No schedules exist at all -- scheduling is not in use
        if ($schedules->isEmpty()) {
            return null;
        }

        // Group schedules by product ID
        $grouped = $schedules->groupBy('schedulable_id');

        // Products WITH schedules that match current day/time
        $scheduledAvailableIds = [];

        foreach ($grouped as $productId => $productSchedules) {
            foreach ($productSchedules as $schedule) {
                $matchesDay = $schedule->day_of_week === null
                    || $schedule->day_of_week === $dayOfWeek;

                $matchesTime = $currentTime >= $schedule->starts_at
                    && $currentTime <= $schedule->ends_at;

                if ($matchesDay && $matchesTime) {
                    $scheduledAvailableIds[] = (int) $productId;
                    break; // One matching schedule is enough
                }
            }
        }

        // All product IDs that have schedules (whether they match or not)
        $scheduledProductIds = $grouped->keys()->map(fn ($id) => (int) $id)->all();

        // Products WITHOUT any schedule are always available
        $allProductIds = Product::where('tenant_id', $tenantId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $unscheduledIds = array_diff($allProductIds, $scheduledProductIds);

        return array_values(array_unique(
            array_merge($unscheduledIds, $scheduledAvailableIds)
        ));
    }

    /**
     * Filter a collection of products based on current time and menu_schedules.
     *
     * Products without any schedule are always included.
     * Products with schedules are included only if a schedule matches now.
     */
    public function filterProductsBySchedule(Collection $products): Collection
    {
        if ($products->isEmpty()) {
            return $products;
        }

        $tenantId = $products->first()->tenant_id;
        $availableIds = $this->getAvailableProductIds($tenantId);

        // null means no scheduling in use -- return all products
        if ($availableIds === null) {
            return $products;
        }

        return $products->filter(
            fn (Product $product) => in_array((int) $product->id, $availableIds, true)
        )->values();
    }
}
