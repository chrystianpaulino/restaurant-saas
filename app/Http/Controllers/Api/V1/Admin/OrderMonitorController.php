<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Support\Helpers\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderMonitorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['items'])
            ->withoutGlobalScopes()
            ->where('tenant_id', TenantContext::getId())
            ->orderByDesc('created_at');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $perPage = min($request->integer('per_page', 20), 100);
        $orders = $query->paginate($perPage);

        return response()->json([
            'data' => OrderResource::collection($orders->items()),
            'meta' => [
                'total'        => $orders->total(),
                'per_page'     => $orders->perPage(),
                'current_page' => $orders->currentPage(),
                'last_page'    => $orders->lastPage(),
            ],
        ]);
    }
}
