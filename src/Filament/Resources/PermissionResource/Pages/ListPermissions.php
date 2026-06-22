<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Filament\Resources\PermissionResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Webkernel\Component\AccessControl\Facades\AccessControl;
use Webkernel\Component\AccessControl\Filament\Resources\PermissionResource;

class ListPermissions extends ListRecords
{
    protected static string $resource = PermissionResource::class;

    #[\Override]
    public function mount(): void
    {
        AccessControl::sync();

        parent::mount();
    }
}
