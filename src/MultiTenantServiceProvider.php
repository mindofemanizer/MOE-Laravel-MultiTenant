<?php

declare(strict_types=1);

namespace Moe\MultiTenant;

use Illuminate\Support\ServiceProvider;
use Moe\MultiTenant\Contracts\TenantContextInterface;
use Moe\MultiTenant\Services\TenantContext;
use Moe\MultiTenant\Services\TenantService;

class MultiTenantServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/moe-multitenant.php', 'moe-multitenant');

        $this->app->singleton(TenantContextInterface::class, function ($app) {
            return new TenantContext();
        });

        $this->app->alias(TenantContextInterface::class, 'moe.tenant');

        $this->app->singleton(TenantService::class, function ($app) {
            return new TenantService($app->make(TenantContextInterface::class));
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([
            __DIR__.'/../config/moe-multitenant.php' => config_path('moe-multitenant.php'),
        ], 'moe-multitenant-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'moe-multitenant-migrations');
    }
}
