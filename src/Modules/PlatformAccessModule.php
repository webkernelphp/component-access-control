<?php declare(strict_types=1);
namespace Webkernel\Component\AccessControl\Modules;
use Webkernel\Component\AccessControl\Contracts\WebkernelModule;

final class PlatformAccessModule implements WebkernelModule
{
    public static function moduleSlug(): string
    {
        return 'access-control';
    }

    public static function isBusinessModule(): bool
    {
        return false;
    }

    public static function permissions(): array
    {
        return [
            'manageRoles',
            'managePermissions',
            'viewSurfaces',
            'assignRoles',
            'managePrivileges',
            'manageBusinessAccess',
        ];
    }

    public static function supportsMultiTenancy(): bool
    {
        return false;
    }

    public static function defaultRoles(): array
    {
        return [
            'access-admin' => [
                'manageRoles',
                'managePermissions',
                'viewSurfaces',
                'assignRoles',
                'managePrivileges',
                'manageBusinessAccess',
            ],
            'access-viewer' => [
                'viewSurfaces',
            ],
        ];
    }
}
