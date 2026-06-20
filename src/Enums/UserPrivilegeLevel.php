<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Enums;

enum UserPrivilegeLevel: string
{
    // Internal
    case APP_OWNER   = 'app-owner';
    case SUPER_ADMIN = 'super-admin';
    case SYSADMIN    = 'sysadmin';
    case STAFF       = 'staff';

    // External (same ranks)
    case EXTERNAL_SUPER_ADMIN = 'external-super-admin';
    case EXTERNAL_SYSADMIN    = 'external-sysadmin';
    case EXTERNAL_STAFF       = 'external-staff';

    public function label(): string
    {
        return match ($this) {
            self::APP_OWNER            => 'Application Owner',
            self::SUPER_ADMIN          => 'Super Administrator',
            self::SYSADMIN             => 'System Administrator',
            self::STAFF                => 'Staff Member',
            self::EXTERNAL_SUPER_ADMIN => 'External Super Administrator',
            self::EXTERNAL_SYSADMIN    => 'External System Administrator',
            self::EXTERNAL_STAFF       => 'External Collaborator',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::APP_OWNER =>
                'Ultimate authority over the platform instance. Reserved for internal users only.',
            self::SUPER_ADMIN =>
                'Full administrative access to all platform features and modules.',
            self::SYSADMIN =>
                'Technical control over infrastructure and system configuration.',
            self::STAFF =>
                'Standard authenticated platform team member with role-assigned permissions.',
            self::EXTERNAL_SUPER_ADMIN =>
                'Full administrative access, equivalent to Super Admin, granted to an external provider.',
            self::EXTERNAL_SYSADMIN =>
                'Technical system access equivalent to SysAdmin, granted externally.',
            self::EXTERNAL_STAFF =>
                'Standard collaborator access, granted to an external contractor.',
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::APP_OWNER                                => 60,
            self::SUPER_ADMIN, self::EXTERNAL_SUPER_ADMIN  => 50,
            self::SYSADMIN,    self::EXTERNAL_SYSADMIN     => 40,
            self::STAFF,       self::EXTERNAL_STAFF        => 30,
        };
    }

    public function isAbove(self $other): bool
    {
        return $this->rank() > $other->rank();
    }

    public function isAtLeast(self $other): bool
    {
        return $this->rank() >= $other->rank();
    }

    public function isBelow(self $other): bool
    {
        return $this->rank() < $other->rank();
    }

    public function isEquivalentTo(self $other): bool
    {
        return $this->rank() === $other->rank();
    }

    public function isInternal(): bool
    {
        return $this->origin() === UserOrigin::INTERNAL;
    }

    public function isExternal(): bool
    {
        return $this->origin() === UserOrigin::EXTERNAL;
    }

    public function origin(): UserOrigin
    {
        return match ($this) {
            self::APP_OWNER,
            self::SUPER_ADMIN,
            self::SYSADMIN,
            self::STAFF              => UserOrigin::INTERNAL,
            self::EXTERNAL_SUPER_ADMIN,
            self::EXTERNAL_SYSADMIN,
            self::EXTERNAL_STAFF     => UserOrigin::EXTERNAL,
        };
    }

    // Collections
    public static function internalLevels(): array
    {
        return [self::APP_OWNER, self::SUPER_ADMIN, self::SYSADMIN, self::STAFF];
    }

    public static function externalLevels(): array
    {
        return [self::EXTERNAL_SUPER_ADMIN, self::EXTERNAL_SYSADMIN, self::EXTERNAL_STAFF];
    }

    public static function allByRank(): array
    {
        $cases = self::cases();
        usort($cases, fn (self $a, self $b) => $b->rank() <=> $a->rank());
        return $cases;
    }

    public static function options(): array
    {
        return array_column(
            array_map(fn (self $c) => [$c->value, $c->label()], self::allByRank()),
            1, 0,
        );
    }
}
