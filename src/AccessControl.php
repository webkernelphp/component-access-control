<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Webkernel\Component\AccessControl\Contracts\WebkernelModule;
use Webkernel\Component\AccessControl\Discovery\FilamentSurfaceScanner;
use Webkernel\Component\AccessControl\Models\Permission;
use Webkernel\Component\AccessControl\Models\Role;
use Webkernel\Component\AccessControl\Registry\ModulePermissionRegistry;
use Webkernel\Component\AccessControl\Services\PermissionSyncService;
use Webkernel\Component\AccessControl\Services\PrivilegeService;
use Webkernel\Component\AccessControl\Services\RoleService;
use Webkernel\Component\AccessControl\Storage\SurfaceManifestStore;

final class AccessControl
{
    public function __construct(
        private readonly ModulePermissionRegistry $registry,
        private readonly PermissionSyncService $syncService,
        private readonly RoleService $roleService,
        private readonly PrivilegeService $privilegeService,
        private readonly FilamentSurfaceScanner $scanner,
        private readonly SurfaceManifestStore $manifestStore,
    ) {}

    /**
     * @param  class-string<WebkernelModule>  $moduleClass
     */
    public function register(string $moduleClass): void
    {
        $this->registry->register($moduleClass);
    }

    public function sync(?string $businessId = null): bool
    {
        return $this->syncService->sync($businessId);
    }

    public function check(
        Authenticatable $user,
        string $permission,
        ?string $module = null,
        ?string $businessId = null,
    ): bool {
        if ($this->privilegeService->bypassesRbac($user)) {
            return true;
        }

        $permissionKey = $module !== null
            ? \Webkernel\Component\AccessControl\Registry\PermissionKeyBuilder::module($module, $permission, $businessId)
            : $permission;

        if (! method_exists($user, 'hasPermissionTo')) {
            return false;
        }

        return $user->hasPermissionTo($permissionKey);
    }

    public function assignRole(Authenticatable $user, string $roleName): void
    {
        $this->roleService->assignRole($user, $roleName);
    }

    public function revokeRole(Authenticatable $user, string $roleName): void
    {
        $this->roleService->revokeRole($user, $roleName);
    }

    /**
     * @param  list<string>  $roleNames
     */
    public function syncRoles(Authenticatable $user, array $roleNames): void
    {
        $this->roleService->syncRoles($user, $roleNames);
    }

    public function createRole(string $name, array $permissionNames = []): Role
    {
        return $this->roleService->createRole($name, $permissionNames);
    }

    public function activateModule(string $moduleSlug, ?string $businessId = null): void
    {
        $this->syncService->sync($businessId);
        $this->roleService->activateModuleDefaults($moduleSlug, $businessId);
    }

    /**
     * @return array<string, class-string<WebkernelModule>>
     */
    public function getRegisteredModules(): array
    {
        return $this->registry->all();
    }

    /**
     * @return list<string>
     */
    public function getModulePermissions(string $moduleSlug, ?string $businessId = null): array
    {
        return $this->registry->permissionsFor($moduleSlug, $businessId);
    }

    /**
     * @return list<\Webkernel\Component\AccessControl\Discovery\FilamentSurface>
     */
    public function getDiscoveredSurfaces(): array
    {
        return $this->scanner->scan();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getManifest(): ?array
    {
        return $this->manifestStore->read();
    }

    /**
     * @return Collection<int, Role>
     */
    public function getRoles(): Collection
    {
        return $this->roleService->allRoles();
    }

    /**
     * @return Collection<int, Permission>
     */
    public function getPermissions(): Collection
    {
        return $this->roleService->allPermissions();
    }

    public function invalidateCaches(): void
    {
        $this->syncService->invalidateCaches();
    }
}
