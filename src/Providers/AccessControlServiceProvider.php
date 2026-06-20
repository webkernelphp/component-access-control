<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Providers;

use Illuminate\Support\ServiceProvider;
use Webkernel\Component\AccessControl\AccessControl;

class AccessControlServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('access-control', fn () => new AccessControl());
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        // TODO: Register DynamicPolicy + ModulePermissionRegistry
    }
}
