<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(\App\Contracts\Frontend\ProductCatalog::class, function ($app) {
            return match (config('frontend_catalog.source', 'demo')) {
                'demo' => $app->make(\App\Repositories\Frontend\DemoProductCatalog::class),
                'database' => $app->make(\App\Repositories\Frontend\DatabaseProductCatalog::class),
                default => throw new \LogicException('Invalid FRONTEND_CATALOG_SOURCE.'),
            };
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Paginator::useBootstrap();
    }
}
