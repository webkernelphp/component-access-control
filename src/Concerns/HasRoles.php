<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Concerns;

use Spatie\Permission\Traits\HasRoles as SpatieHasRoles;

trait HasRoles
{
    use SpatieHasRoles {
        SpatieHasRoles::hasPermissionTo as spatieHasPermissionTo;
    }

    public function getDefaultGuardName(): string
    {
        return (string) config('access-control.guard', 'web');
    }

    public function hasPermissionTo($permission, $guardName = null): bool
    {
        if ($this->bypassesAccessControl()) {
            return true;
        }

        return $this->spatieHasPermissionTo($permission, $guardName);
    }

    protected function bypassesAccessControl(): bool
    {
        if (! config('access-control.super_admin_bypass', true)) {
            return false;
        }

        if (! method_exists($this, 'isSuperAdmin')) {
            return false;
        }
        if ($this->isSuperAdmin()) {
            return true;
        }
        return method_exists($this, 'isAppOwner') && $this->isAppOwner();
    }
}
