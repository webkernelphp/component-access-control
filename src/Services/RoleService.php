<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Webkernel\Component\AccessControl\Models\Permission;
use Webkernel\Component\AccessControl\Models\Role;
use Webkernel\Component\AccessControl\Registry\ModulePermissionRegistry;
use Webkernel\Component\AccessControl\Registry\PermissionKeyBuilder;

final class RoleService
{
    public function __construct(
        private readonly ModulePermissionRegistry $registry,
        private readonly PermissionSyncService $syncService,
    ) {}

    public function createRole(string $name, array $permissionNames = []): Role
    {
        $guard = (string) config('access-control.guard', 'web');

        $role = Role::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => $guard,
        ]);

        if ($permissionNames !== []) {
            $role->syncPermissions($permissionNames);
        }

        $this->syncService->invalidateCaches();

        return $role;
    }

    public function assignRole(Authenticatable $user, string $roleName): void
    {
        if (! method_exists($user, 'assignRole')) {
            throw new \RuntimeException('User model must use HasRoles.');
        }

        $user->assignRole($roleName);
        $this->syncService->invalidateCaches();
    }

    public function revokeRole(Authenticatable $user, string $roleName): void
    {
        if (! method_exists($user, 'removeRole')) {
            throw new \RuntimeException('User model must use HasRoles.');
        }

        $user->removeRole($roleName);
        $this->syncService->invalidateCaches();
    }

    /**
     * @param  list<string>  $roleNames
     */
    public function syncRoles(Authenticatable $user, array $roleNames): void
    {
        if (! method_exists($user, 'syncRoles')) {
            throw new \RuntimeException('User model must use HasRoles.');
        }

        $user->syncRoles($roleNames);
        $this->syncService->invalidateCaches();
    }

    /**
     * @return Collection<int, Role>
     */
    public function allRoles(): Collection
    {
        return Role::query()->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Permission>
     */
    public function allPermissions(): Collection
    {
        return Permission::query()->orderBy('name')->get();
    }

    public function activateModuleDefaults(string $moduleSlug, ?string $businessId = null): void
    {
        $moduleClass = $this->registry->get($moduleSlug);

        if ($moduleClass === null) {
            return;
        }

        $guard = (string) config('access-control.guard', 'web');

        foreach ($moduleClass::defaultRoles() as $roleName => $permissions) {
            $scopedRoleName = $businessId !== null
                ? "{$moduleSlug}:{$roleName}@business:{$businessId}"
                : "{$moduleSlug}:{$roleName}@platform";

            $role = Role::query()->firstOrCreate([
                'name' => $scopedRoleName,
                'guard_name' => $guard,
            ]);

            $permissionKeys = array_map(
                fn (string $permission): string => PermissionKeyBuilder::module(
                    $moduleSlug,
                    $permission,
                    $moduleClass::isBusinessModule() ? $businessId : null,
                ),
                $permissions,
            );

            $role->syncPermissions($permissionKeys);
        }

        $this->syncService->invalidateCaches();
    }
}
