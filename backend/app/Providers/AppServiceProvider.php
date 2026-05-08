<?php

namespace App\Providers;

use App\Services\ExchangeRateService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ExchangeRateService::class, function () {
            return new ExchangeRateService(
                apiUrl:        (string) config('services.exchange.url'),
                base:          (string) config('services.exchange.base'),
                targets:       (array)  config('services.exchange.targets'),
            );
        });
    }

    public function boot(): void
    {
    }
}
