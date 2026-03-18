<?php

namespace App\Providers;

use App\Domain\Payment\Events\PaymentReceived;
use App\Listeners\ConfirmOrderAfterPayment;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(PaymentReceived::class, ConfirmOrderAfterPayment::class);
    }
}
