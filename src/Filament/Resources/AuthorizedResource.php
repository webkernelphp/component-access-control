<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Filament\Resources;

use Filament\Resources\Resource;

/**
 * Base resource for Webkernel modules — wires canAccess() to webkernel_auth().
 */
abstract class AuthorizedResource extends Resource
{
    public static function canAccess(): bool
    {
        return webkernel_auth('resource', static::class);
    }
}
