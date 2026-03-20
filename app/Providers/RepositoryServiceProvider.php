<?php

namespace App\Providers;

use App\Domain\Catalog\Repositories\CategoryRepositoryInterface;
use App\Domain\Catalog\Repositories\EloquentCategoryRepository;
use App\Domain\Catalog\Repositories\EloquentProductRepository;
use App\Domain\Catalog\Repositories\ProductRepositoryInterface;
use App\Domain\Catalog\Services\CatalogService;
use App\Domain\Catalog\Services\MenuScheduleService;
use App\Domain\Order\Repositories\EloquentOrderRepository;
use App\Domain\Order\Repositories\OrderRepositoryInterface;
use App\Domain\Payment\Gateways\MercadoPagoPixGateway;
use App\Domain\Payment\Repositories\EloquentPaymentRepository;
use App\Domain\Payment\Repositories\PaymentRepositoryInterface;
use App\Domain\Payment\Services\PaymentService;
use App\Domain\Payment\Services\WebhookProcessorService;
use App\Domain\Tenant\Repositories\EloquentTenantRepository;
use App\Domain\Tenant\Repositories\TenantRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TenantRepositoryInterface::class, EloquentTenantRepository::class);
        $this->app->bind(OrderRepositoryInterface::class, EloquentOrderRepository::class);
        $this->app->bind(ProductRepositoryInterface::class, EloquentProductRepository::class);
        $this->app->bind(CategoryRepositoryInterface::class, EloquentCategoryRepository::class);
        $this->app->bind(PaymentRepositoryInterface::class, EloquentPaymentRepository::class);

        $this->app->singleton(CatalogService::class, function ($app) {
            return new CatalogService(
                products: $app->make(ProductRepositoryInterface::class),
                categories: $app->make(CategoryRepositoryInterface::class),
            );
        });

        $this->app->singleton(MenuScheduleService::class);

        $this->app->singleton(MercadoPagoPixGateway::class, function () {
            return new MercadoPagoPixGateway(
                accessToken: config('services.mercadopago.access_token', ''),
                webhookSecret: config('services.mercadopago.webhook_secret', ''),
            );
        });

        $this->app->singleton(PaymentService::class, function ($app) {
            return new PaymentService(
                payments: $app->make(PaymentRepositoryInterface::class),
                gateways: [
                    $app->make(MercadoPagoPixGateway::class),
                ],
            );
        });

        $this->app->singleton(WebhookProcessorService::class, function ($app) {
            return new WebhookProcessorService(
                paymentService: $app->make(PaymentService::class),
                mercadoPagoGateway: $app->make(MercadoPagoPixGateway::class),
            );
        });
    }
}
