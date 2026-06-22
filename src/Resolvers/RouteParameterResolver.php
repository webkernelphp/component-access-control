<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Resolvers;

final class RouteParameterResolver
{
    public function resolve(mixed $subject = null): ?string
    {
        $request = request();

        if ($request === null) {
            return null;
        }

        $business = $request->route('business');

        if (is_string($business) && $business !== '') {
            return $business;
        }

        if (is_object($business) && method_exists($business, 'getKey')) {
            return (string) $business->getKey();
        }

        return null;
    }
}
