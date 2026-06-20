<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static void register(string $moduleClass)
 * @method static bool check($user, string $permission, ?string $module = null, $business = null)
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
