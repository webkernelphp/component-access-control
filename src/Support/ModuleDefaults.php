<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Support;

use Webkernel\Component\AccessControl\Contracts\WebkernelModule;

final class ModuleDefaults
{
    /**
     * @param  class-string<WebkernelModule>  $moduleClass
     */
    public static function bypassPrivilegeCheck(string $moduleClass): bool
    {
        if (! method_exists($moduleClass, 'bypassPrivilegeCheck')) {
            return true;
        }

        return $moduleClass::bypassPrivilegeCheck();
    }
}
