<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Filament\Widgets;

use Filament\Widgets\Widget;

/**
 * Base widget for Webkernel modules — wires canView() to webkernel_auth().
 */
abstract class AuthorizedWidget extends Widget
{
    public static function canView(): bool
    {
        return webkernel_auth('widget', static::class);
    }
}
