<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Registry;

use Illuminate\Support\Str;
use Webkernel\Component\AccessControl\Discovery\FilamentSurfaceType;

final class PermissionKeyBuilder
{
    public static function filament(
        string $panelId,
        FilamentSurfaceType $type,
        string $slug,
        string $action,
        ?string $parentSlug = null,
    ): string {
        $segments = ['webkernel', $panelId, $type->value];

        if ($parentSlug !== null) {
            $segments[] = $parentSlug;
        }

        $segments[] = $slug;
        $segments[] = $action;

        return implode('.', $segments);
    }

    public static function module(
        string $moduleSlug,
        string $permission,
        ?string $businessId = null,
    ): string {
        $key = $moduleSlug . '::' . $permission;

        return $businessId !== null
            ? $key . '@business:' . $businessId
            : $key . '@platform';
    }

    public static function slugFromClass(string $class): string
    {
        $base = class_basename($class);

        $base = (string) preg_replace('/(Resource|Page|Widget|Cluster|RelationManager)$/', '', $base);

        return Str::kebab($base !== '' ? $base : class_basename($class));
    }
}
