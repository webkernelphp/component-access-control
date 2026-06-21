<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Filament\Pages;

use Filament\Pages\Page;

/**
 * Base page for Webkernel modules — wires canAccess() to webkernel_auth().
 */
abstract class AuthorizedPage extends Page
{
    public static function canAccess(): bool
    {
        return webkernel_auth('page', static::class);
    }
}
