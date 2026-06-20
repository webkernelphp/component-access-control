<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Enums;

use Webkernel\Component\AccessControl\Enums\UserPrivilegeLevel;

enum UserOrigin: string
{
    case INTERNAL = 'internal';
    case EXTERNAL = 'external';

    public function label(): string
    {
        return match ($this) {
            self::INTERNAL => 'Internal',
            self::EXTERNAL => 'External',
        };
    }

    /**
     * Validate that origin is compatible with the requested privilege level.
     *
     * EXTERNAL users may ONLY hold external privilege levels.
     */
    public function assertCompatible(UserPrivilegeLevel $privilege): void
    {
        if ($this === self::EXTERNAL && !$privilege->isExternal()) {
            throw new \LogicException(
                "External users may only hold external privilege levels, not {$privilege->value}"
            );
        }
    }
}
