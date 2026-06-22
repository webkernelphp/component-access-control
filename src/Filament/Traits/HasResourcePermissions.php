<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Filament\Traits;

trait HasResourcePermissions
{
    public static function can(string $action, ?\Illuminate\Database\Eloquent\Model $record = null): bool
    {
        $user = \Filament\Facades\Filament::auth()->user();

        if ($user === null) {
            return false;
        }

        return \Webkernel\Component\AccessControl\Facades\AccessControl::check(
            $user,
            $action,
            static::moduleSlug(),
            session('webkernel.current_business_id'),
        );
    }

    protected static function moduleSlug(): ?string
    {
        return null;
    }
}
