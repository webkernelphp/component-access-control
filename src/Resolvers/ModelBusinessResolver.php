<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Resolvers;

use Webkernel\Component\AccessControl\Contracts\BelongsToBusiness;

final class ModelBusinessResolver
{
    public function resolve(mixed $subject = null): ?string
    {
        if ($subject instanceof BelongsToBusiness) {
            return $subject->getBusinessId();
        }

        if (is_object($subject) && isset($subject->business_id) && is_string($subject->business_id)) {
            return $subject->business_id;
        }

        return null;
    }
}
