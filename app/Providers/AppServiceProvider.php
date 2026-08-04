<?php

namespace App\Providers;

use App\Services\Location\LocationApiInterface;
use App\Services\Location\LocationRepository;
use App\Services\Location\NullLocationApi;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LocationApiInterface::class, NullLocationApi::class);

        $this->app->singleton(LocationRepository::class, function ($app) {
            return new LocationRepository(
                $app->make(LocationApiInterface::class),
                $app->make(CacheFactory::class)->store()
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
          
    }
}
