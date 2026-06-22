<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Webkernel\Component\AccessControl\Filament\Pages\DiscoveredSurfaces;
use Webkernel\Component\AccessControl\Filament\Resources\PermissionResource;
use Webkernel\Component\AccessControl\Filament\Resources\RoleResource;

final class AccessControlPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'webkernel-access-control';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                RoleResource::class,
                PermissionResource::class,
            ])
            ->pages([
                DiscoveredSurfaces::class,
            ]);
    }

    public function boot(Panel $panel): void {}
}
