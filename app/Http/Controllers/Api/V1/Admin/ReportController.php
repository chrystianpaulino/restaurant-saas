<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Support\Helpers\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function sales(Request $request): JsonResponse
    {
        $days = min($request->integer('days', 7), 90);

        $sales = Order::withoutGlobalScopes()
            ->where('tenant_id', TenantContext::getId())
            ->whereNotIn('status', ['cancelled'])
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as total_orders, SUM(total_amount) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json(['data' => $sales]);
    }

    public function topProducts(Request $request): JsonResponse
    {
        $limit = min($request->integer('limit', 10), 50);

        $products = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.tenant_id', TenantContext::getId())
            ->whereNotIn('orders.status', ['cancelled'])
            ->selectRaw('order_items.product_name, SUM(order_items.quantity) as total_sold, SUM(order_items.subtotal) as revenue')
            ->groupBy('order_items.product_name')
            ->orderByDesc('total_sold')
            ->limit($limit)
            ->get();

        return response()->json(['data' => $products]);
    }
}
