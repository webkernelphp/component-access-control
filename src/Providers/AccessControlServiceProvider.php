<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Providers;

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Webkernel\Component\AccessControl\AccessControl;
use Webkernel\Component\AccessControl\Auth\WebkernelAuth;
use Webkernel\Component\AccessControl\Filament\FilamentAuthorizationHook;
use Webkernel\Component\AccessControl\Filament\Http\Middleware\EnforceFilamentAuthorization;

class AccessControlServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/access-control.php', 'access-control');

        $this->app->singleton(WebkernelAuth::class, fn () => new WebkernelAuth(
            denyAll: (bool) config('access-control.deny_all', false),
        ));

        $this->app->singleton('access-control', fn () => new AccessControl());

        // Must register before LivewireServiceProvider::boot() wires ComponentHookRegistry.
        Livewire::componentHook(FilamentAuthorizationHook::class);

        Panel::configureUsing(function (Panel $panel): void {
            $panel->authMiddleware([
                EnforceFilamentAuthorization::class,
            ], isPersistent: true);
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        if (! app(WebkernelAuth::class)->deniesAll()) {
            return;
        }

        // Resource navigation relies on policies (viewAny).
        Gate::before(static fn (): ?bool => false);

        // Belt-and-suspenders for SPA / edge cases where Livewire hooks do not fire.
        Filament::serving(function (): void {
            if (! Filament::auth()->check()) {
                return;
            }

            abort(403, 'Access denied by Webkernel access control.');
        });
    }
}
