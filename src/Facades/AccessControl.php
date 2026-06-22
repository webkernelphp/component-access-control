<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Facades;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Webkernel\Component\AccessControl\Models\Permission;
use Webkernel\Component\AccessControl\Models\Role;

/**
 * @method static void register(string $moduleClass)
 * @method static bool sync(?string $businessId = null)
 * @method static bool check(\Illuminate\Contracts\Auth\Authenticatable $user, string $permission, ?string $module = null, ?string $businessId = null)
 * @method static void assignRole(\Illuminate\Contracts\Auth\Authenticatable $user, string $roleName)
 * @method static void revokeRole(\Illuminate\Contracts\Auth\Authenticatable $user, string $roleName)
 * @method static void syncRoles(\Illuminate\Contracts\Auth\Authenticatable $user, array $roleNames)
 * @method static Role createRole(string $name, array $permissionNames = [])
 * @method static void activateModule(string $moduleSlug, ?string $businessId = null)
 * @method static array getRegisteredModules()
 * @method static array getModulePermissions(string $moduleSlug, ?string $businessId = null)
 * @method static array getDiscoveredSurfaces()
 * @method static array|null getManifest()
 * @method static Collection getRoles()
 * @method static Collection getPermissions()
 * @method static void invalidateCaches()
 *
 * @see \Webkernel\Component\AccessControl\AccessControl
 */
class AccessControl extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'access-control';
    }
}
