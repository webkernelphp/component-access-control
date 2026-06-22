<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Auth;

use Webkernel\Component\AccessControl\Services\FilamentAuthorizationService;

final class WebkernelAuth
{
    public function __construct(
        private readonly FilamentAuthorizationService $authorization,
        private readonly bool $denyAll = false,
    ) {}

    public function check(
        FilamentComponentType|string $type,
        string $namespaceOrClass,
        ?string $directory = null,
    ): bool {
        if ($this->denyAll) {
            return false;
        }

        return $this->authorization->check($type, $namespaceOrClass, $directory);
    }

    public function checkClass(FilamentComponentType|string $type, string $class): bool
    {
        if ($this->denyAll) {
            return false;
        }

        return $this->authorization->checkClass($type, $class);
    }

    public function deniesAll(): bool
    {
        return $this->denyAll;
    }
}
