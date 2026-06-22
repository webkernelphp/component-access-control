<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Resolvers;

use Filament\Facades\Filament;
use Webkernel\Component\Business\Models\Business;

final class FilamentTenantResolver
{
    public function resolve(mixed $subject = null): ?string
    {
        $tenant = Filament::getTenant();

        if ($tenant === null) {
            return null;
        }

        if ($tenant instanceof Business) {
            return (string) $tenant->getKey();
        }

        if (method_exists($tenant, 'business') && $tenant->business !== null) {
            return (string) $tenant->business->getKey();
        }

        if (isset($tenant->business_id) && is_string($tenant->business_id)) {
            return $tenant->business_id;
        }

        return null;
    }
}
