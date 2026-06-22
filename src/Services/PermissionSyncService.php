<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Services;

use Illuminate\Support\Facades\Cache;
use Spatie\Permission\PermissionRegistrar;
use Webkernel\Component\AccessControl\Discovery\FilamentSurfaceScanner;
use Webkernel\Component\AccessControl\Models\Permission;
use Webkernel\Component\AccessControl\Registry\ModulePermissionRegistry;
use Webkernel\Component\AccessControl\Storage\SurfaceManifestStore;

final readonly class PermissionSyncService
{
    public function __construct(
        private FilamentSurfaceScanner $scanner,
        private ModulePermissionRegistry $registry,
        private SurfaceManifestStore $manifestStore,
        private PermissionRegistrar $permissionRegistrar,
    ) {}

    public function sync(?string $businessId = null): bool
    {
        $surfaces = $this->scanner->scan();
        $modulePermissions = $this->registry->allPermissionKeys($businessId);

        $surfaceData = array_map(
            static fn (\Webkernel\Component\AccessControl\Discovery\FilamentSurface $surface): array => $surface->toArray(),
            $surfaces,
        );

        $nextHash = $this->manifestStore->computeHash($surfaceData, $modulePermissions);
        $strategy = (string) config('access-control.sync_strategy', 'boot');

        if ($strategy === 'manifest' && $nextHash === $this->manifestStore->currentHash()) {
            return false;
        }

        $filamentPermissions = [];

        foreach ($surfaces as $surface) {
            foreach ($surface->permissionKeys() as $permission) {
                $filamentPermissions[] = $permission;
            }
        }

        $allPermissions = array_values(array_unique([
            ...$filamentPermissions,
            ...$modulePermissions,
        ]));

        $guard = (string) config('access-control.guard', 'web');

        foreach ($allPermissions as $permissionName) {
            Permission::query()->firstOrCreate([
                'name' => $permissionName,
                'guard_name' => $guard,
            ]);
        }

        $this->manifestStore->write($surfaces, $modulePermissions);
        $this->invalidateCaches();

        return true;
    }

    public function invalidateCaches(): void
    {
        $this->permissionRegistrar->forgetCachedPermissions();
        Cache::forget((string) config('access-control.manifest.cache_key'));
    }
}
