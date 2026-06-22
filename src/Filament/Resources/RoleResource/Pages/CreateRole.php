<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Filament\Resources\RoleResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Webkernel\Component\AccessControl\Filament\Resources\RoleResource;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[\Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['guard_name'] = config('access-control.guard', 'web');

        return $data;
    }
}
