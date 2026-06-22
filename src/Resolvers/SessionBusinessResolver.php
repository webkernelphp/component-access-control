<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Resolvers;

final class SessionBusinessResolver
{
    public function resolve(mixed $subject = null): ?string
    {
        $businessId = session('webkernel.current_business_id');

        return is_string($businessId) && $businessId !== '' ? $businessId : null;
    }
}
