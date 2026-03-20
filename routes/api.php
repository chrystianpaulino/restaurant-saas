<?php

use App\Http\Controllers\Api\V1\Admin\CategoryController;
use App\Http\Controllers\Api\V1\Admin\OrderMonitorController;
use App\Http\Controllers\Api\V1\Admin\ProductController;
use App\Http\Controllers\Api\V1\Admin\ReportController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\Kds\KdsOrderController;
use App\Http\Controllers\Api\V1\Kiosk\MenuController;
use App\Http\Controllers\Api\V1\Kiosk\OrderController;
use App\Http\Controllers\Api\V1\Kiosk\PaymentController;
use App\Http\Controllers\Api\V1\Master;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // ── Health ──────────────────────────────────────────────────────────────
    Route::get('health', fn () => response()->json([
        'status'    => 'ok',
        'timestamp' => now()->toIso8601String(),
    ]));

    // ── Auth (tenant-aware) ─────────────────────────────────────────────────
    Route::middleware(['tenant'])->group(function () {
        Route::post('auth/login', [AuthController::class, 'login'])
            ->middleware('throttle:10,1');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('auth/logout', [AuthController::class, 'logout']);
            Route::get('auth/me', [AuthController::class, 'me']);
        });
    });

    // ── Kiosk (sem autenticação — resolvido por subdomínio) ─────────────────
    Route::prefix('kiosk')
        ->middleware(['tenant', 'tenant.active'])
        ->group(function () {
            Route::get('menu', [MenuController::class, 'index']);
            Route::get('menu/categories', [MenuController::class, 'categories']);
            Route::get('menu/categories/{categoryId}/products', [MenuController::class, 'products']);

            Route::post('orders', [OrderController::class, 'store'])
                ->middleware('throttle:20,1');
            Route::get('orders/{orderId}/payment-status', [OrderController::class, 'paymentStatus']);

            // Payment
            Route::post('orders/{orderId}/payment/pix', [PaymentController::class, 'initiatePixPayment'])
                ->middleware('throttle:10,1');
            Route::post('orders/{orderId}/payment/pinpad', [PaymentController::class, 'initiatePinpadPayment'])
                ->middleware('throttle:10,1');
            Route::get('orders/{orderId}/payment/status', [PaymentController::class, 'checkStatus']);
        });

    // ── KDS (autenticado — staff/manager/admin) ─────────────────────────────
    Route::prefix('kds')
        ->middleware(['tenant', 'tenant.active', 'auth:sanctum', 'role:tenant_admin,manager,staff'])
        ->group(function () {
            Route::get('orders', [KdsOrderController::class, 'index']);
            Route::patch('orders/{orderId}/status', [KdsOrderController::class, 'updateStatus']);
        });

    // ── Webhooks (no tenant middleware — gateway callbacks) ──────────────
    Route::post('webhooks/{gateway}', [PaymentController::class, 'webhook'])
        ->middleware('throttle:60,1')
        ->where('gateway', 'mercadopago|pagseguro');

    // ── Admin (autenticado — manager/admin) ─────────────────────────────────
    Route::prefix('admin')
        ->middleware(['tenant', 'tenant.active', 'auth:sanctum', 'role:tenant_admin,manager'])
        ->group(function () {
            Route::apiResource('categories', CategoryController::class);
            Route::apiResource('products', ProductController::class);
            Route::get('orders', [OrderMonitorController::class, 'index']);
            Route::get('reports/sales', [ReportController::class, 'sales']);
            Route::get('reports/top-products', [ReportController::class, 'topProducts']);
        });

    // ── Master Auth (no tenant middleware — master admin login) ──────────────
    Route::post('auth/master-login', [AuthController::class, 'masterLogin'])
        ->middleware('throttle:5,1');

    // ── Master Admin (no tenant middleware — master admins access all tenants) ─
    Route::prefix('master')
        ->middleware(['auth:sanctum', 'role:master_admin'])
        ->group(function () {
            Route::apiResource('tenants', Master\TenantController::class);
            Route::post('tenants/{tenant}/suspend', [Master\TenantController::class, 'suspend']);
            Route::post('tenants/{tenant}/activate', [Master\TenantController::class, 'activate']);
            Route::apiResource('users', Master\UserController::class);
            Route::get('stats', [Master\TenantController::class, 'stats']);
        });
});
