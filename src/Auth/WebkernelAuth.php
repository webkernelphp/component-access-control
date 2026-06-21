<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Auth;

use ReflectionClass;

final class WebkernelAuth
{
    public function __construct(
        private readonly bool $denyAll = false,
    ) {}

    /**
     * Sovereign authorization entry point.
     *
     * Accepts either (type, FQCN) or (type, namespace, directory) — mirroring
     * what module authors would write inside canAccess() / canView().
     */
    public function check(
        FilamentComponentType|string $type,
        string $namespaceOrClass,
        ?string $directory = null,
    ): bool {
        $type = $type instanceof FilamentComponentType
            ? $type
            : FilamentComponentType::from($type);

        if ($this->denyAll) {
            return false;
        }

        if ($directory === null) {
            return $this->checkClass($type, $namespaceOrClass);
        }

        // Future: resolve module from namespace + directory, then RBAC lookup.
        return true;
    }

    public function checkClass(FilamentComponentType|string $type, string $class): bool
    {
        $type = $type instanceof FilamentComponentType
            ? $type
            : FilamentComponentType::from($type);

        if ($this->denyAll) {
            return false;
        }

        if (! class_exists($class)) {
            return false;
        }

        $ref = new ReflectionClass($class);

        return $this->check($type, $ref->getNamespaceName(), dirname($ref->getFileName() ?: ''));
    }

    public function deniesAll(): bool
    {
        return $this->denyAll;
    }
}
