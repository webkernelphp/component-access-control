<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Resolvers;

final class BusinessContextResolver
{
    public function resolve(mixed $subject = null): ?string
    {
        /** @var list<class-string> $resolverClasses */
        $resolverClasses = config('access-control.business_context_resolvers', []);

        foreach ($resolverClasses as $resolverClass) {
            if (! class_exists($resolverClass)) {
                continue;
            }

            $resolver = app($resolverClass);

            if (! method_exists($resolver, 'resolve')) {
                continue;
            }

            $businessId = $resolver->resolve($subject);

            if (is_string($businessId) && $businessId !== '') {
                return $businessId;
            }
        }

        return null;
    }
}
