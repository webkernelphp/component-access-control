<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Filament\Traits;

trait HasPagePermissions
{
    /**
     * @return array<string, string>
     */
    public static function getPagePermissions(): array
    {
        return [];
    }

    public function can(string $action): bool
    {
        $user = \Filament\Facades\Filament::auth()->user();

        if ($user === null) {
            return false;
        }

        return \Webkernel\Component\AccessControl\Facades\AccessControl::check(
            $user,
            $action,
            $this->moduleSlug(),
            session('webkernel.current_business_id'),
        );
    }

    protected function moduleSlug(): ?string
    {
        return null;
    }
}
