<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Webkernel\Component\AccessControl\Enums\UserPrivilegeLevel;

final class PrivilegeService
{
    public function bypassesRbac(Authenticatable $user): bool
    {
        if (! config('access-control.super_admin_bypass', true)) {
            return false;
        }

        if (method_exists($user, 'isAppOwner') && $user->isAppOwner()) {
            return true;
        }

        return method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
    }

    public function canGrant(
        Authenticatable $granter,
        UserPrivilegeLevel $targetLevel,
    ): bool {
        if (! method_exists($granter, 'getPrivilegeLevel')) {
            return false;
        }

        $granterLevel = $granter->getPrivilegeLevel();

        if ($granterLevel === null) {
            return false;
        }

        if ($targetLevel === UserPrivilegeLevel::APP_OWNER) {
            return $granterLevel === UserPrivilegeLevel::APP_OWNER;
        }

        return $granterLevel->isAtLeast($targetLevel);
    }
}
