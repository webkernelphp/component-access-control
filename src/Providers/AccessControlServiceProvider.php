<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Providers;

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Webkernel\Component\AccessControl\AccessControl;
use Webkernel\Component\AccessControl\Auth\WebkernelAuth;
use Webkernel\Component\AccessControl\Config\AccessControlConfigInjection;
use Webkernel\Component\AccessControl\Discovery\FilamentSurfaceScanner;
use Webkernel\Component\AccessControl\Filament\FilamentAuthorizationHook;
use Webkernel\Component\AccessControl\Policies\DynamicPolicy;
use Webkernel\Component\AccessControl\Registry\ModulePermissionRegistry;
use Webkernel\Component\AccessControl\Services\FilamentAuthorizationService;
use Webkernel\Component\AccessControl\Services\PermissionSyncService;
use Webkernel\Component\AccessControl\Services\PrivilegeService;
use Webkernel\Component\AccessControl\Services\RoleService;
use Webkernel\Component\AccessControl\Bootstrap\PlatformOwnerBootstrapper;
use Webkernel\Component\AccessControl\Modules\PlatformAccessModule;
use Webkernel\Component\AccessControl\Storage\SurfaceManifestStore;
use Webkernel\Component\Config\Bootstrappers\ConfigInjectionDispatcher;

class AccessControlServiceProvider extends ServiceProvider
{
    #[\Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/access-control.php', 'access-control');

        if ($this->app->bound(ConfigInjectionDispatcher::class)) {
            $this->app->make(ConfigInjectionDispatcher::class)
                ->add(new AccessControlConfigInjection());
        }

        $this->app->singleton(ModulePermissionRegistry::class);
        $this->app->singleton(SurfaceManifestStore::class);
        $this->app->singleton(FilamentSurfaceScanner::class);
        $this->app->singleton(PrivilegeService::class);
        $this->app->singleton(FilamentAuthorizationService::class);
        $this->app->singleton(PermissionSyncService::class);
        $this->app->singleton(RoleService::class);
        $this->app->singleton(PlatformOwnerBootstrapper::class);
        $this->app->singleton(AccessControl::class);
        $this->app->singleton('access-control', fn ($app) => $app->make(AccessControl::class));

        $this->app->singleton(WebkernelAuth::class, fn (): \Webkernel\Component\AccessControl\Auth\WebkernelAuth => new WebkernelAuth(
            authorization: $this->app->make(FilamentAuthorizationService::class),
            denyAll: (bool) config('access-control.deny_all', false),
        ));

        $this->app->singleton(AccessControlPlugin::class);

        Livewire::componentHook(FilamentAuthorizationHook::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'access-control');

        $this->app->make(AccessControl::class)->register(PlatformAccessModule::class);

        Gate::guessPolicyNamesUsing(fn (): string => DynamicPolicy::class);

        $this->app->booted(function (): void {
            if (! $this->shouldSyncOnBoot()) {
                return;
            }

            if (! $this->databaseReady()) {
                return;
            }

            $this->app->make(PermissionSyncService::class)->sync();
            $this->app->make(PlatformOwnerBootstrapper::class)->ensure();
        });

        if (! app(WebkernelAuth::class)->deniesAll()) {
            return;
        }

        Gate::before(static fn (): bool => false);

        Filament::serving(function (): void {
            if (! Filament::auth()->check()) {
                return;
            }

            abort(403, 'Access denied by Webkernel access control.');
        });
    }

    private function shouldSyncOnBoot(): bool
    {
        $strategy = (string) config('access-control.sync_strategy', 'boot');

        return in_array($strategy, ['boot', 'manifest'], true);
    }

    private function databaseReady(): bool
    {
        try {
            return $this->app->make(PermissionRegistrar::class) !== null
                && $this->app->make('db')->connection(
                    config('access-control.connection', 'webkernel_primary'),
                )->getSchemaBuilder()->hasTable(
                    config('access-control.tables.permissions', 'permissions'),
                );
        } catch (\Throwable) {
            return false;
        }
    }
}
