<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Webkernel\Component\AccessControl\Registry\ModulePermissionRegistry;
use Webkernel\Component\AccessControl\Resolvers\BusinessContextResolver;
use Webkernel\Component\AccessControl\Services\PrivilegeService;
use Webkernel\Component\AccessControl\Support\ModuleDefaults;

final class DynamicPolicy
{
    public function __construct(
        private readonly PrivilegeService $privilegeService,
        private readonly ModulePermissionRegistry $registry,
        private readonly BusinessContextResolver $businessContextResolver,
    ) {}

    /**
     * @param  array<int, mixed>  $arguments
     */
    public function __call(string $method, array $arguments): bool
    {
        $user = $arguments[0] ?? null;
        $subject = $arguments[1] ?? null;

        if (! $user instanceof Authenticatable) {
            return false;
        }

        $moduleClass = $subject instanceof Model
            ? $this->registry->moduleForModel($subject)
            : null;

        if ($moduleClass !== null && ! ModuleDefaults::bypassPrivilegeCheck($moduleClass) && $this->privilegeService->bypassesRbac($user)) {
            return true;
        }

        if ($this->privilegeService->bypassesRbac($user) && $moduleClass === null) {
            return true;
        }

        $businessId = $this->businessContextResolver->resolve($subject);
        $permissionKey = $this->registry->buildKey($method, $subject, $businessId, $moduleClass);

        if (! method_exists($user, 'hasPermissionTo')) {
            return false;
        }

        return $user->hasPermissionTo($permissionKey);
    }
}
