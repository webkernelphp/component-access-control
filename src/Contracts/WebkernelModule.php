<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Contracts;

interface WebkernelModule
{
    public static function moduleSlug(): string;

    public static function isBusinessModule(): bool;

    /**
     * @return list<string>
     */
    public static function permissions(): array;

    public static function supportsMultiTenancy(): bool;

    /**
     * @return array<string, list<string>>
     */
    public static function defaultRoles(): array;
}
