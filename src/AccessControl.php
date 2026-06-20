<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl;

/**
 * Central AccessControl API (work in progress).
 *
 * This will become the main entry point for:
 * - Registering modules and their permissions
 * - Checking permissions
 * - Assigning platform privileges and business managers
 * - Dynamic RBAC
 */
class AccessControl
{
    /**
     * Register a module's permission declaration.
     */
    public static function register(string $moduleClass): void
    {
        // TODO: forward to ModulePermissionRegistry
    }

    /**
     * Quick permission check.
     */
    public static function check($user, string $permission, ?string $module = null, $business = null): bool
    {
        // Will use DynamicPolicy + Spatie eventually
        return $user->can($module ? "$module::$permission" : $permission);
    }

    // Additional methods (assignRole, designateBusinessManager, etc.) will be implemented
    // following the design in readme.component-access-control.md
}
