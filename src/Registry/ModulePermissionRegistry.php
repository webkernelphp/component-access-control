<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Registry;

use Illuminate\Database\Eloquent\Model;
use Webkernel\Component\AccessControl\Contracts\WebkernelModule;

final class ModulePermissionRegistry
{
    /** @var array<string, class-string<WebkernelModule>> */
    private array $modules = [];

    /**
     * @param  class-string<WebkernelModule>  $moduleClass
     */
    public function register(string $moduleClass): void
    {
        if (! is_subclass_of($moduleClass, WebkernelModule::class)) {
            throw new \InvalidArgumentException("{$moduleClass} must implement WebkernelModule.");
        }

        $this->modules[$moduleClass::moduleSlug()] = $moduleClass;
    }

    /**
     * @return array<string, class-string<WebkernelModule>>
     */
    public function all(): array
    {
        return $this->modules;
    }

    public function get(string $moduleSlug): ?string
    {
        return $this->modules[$moduleSlug] ?? null;
    }

    /**
     * @return list<string>
     */
    public function permissionsFor(string $moduleSlug, ?string $businessId = null): array
    {
        $moduleClass = $this->get($moduleSlug);

        if ($moduleClass === null) {
            return [];
        }

        $scopeBusinessId = $moduleClass::isBusinessModule() ? $businessId : null;

        return array_map(
            fn (string $permission): string => PermissionKeyBuilder::module(
                $moduleSlug,
                $permission,
                $scopeBusinessId,
            ),
            $moduleClass::permissions(),
        );
    }

    /**
     * @return list<string>
     */
    public function allPermissionKeys(?string $businessId = null): array
    {
        $keys = [];

        foreach ($this->modules as $slug => $moduleClass) {
            $scopeBusinessId = $moduleClass::isBusinessModule() ? $businessId : null;

            foreach ($moduleClass::permissions() as $permission) {
                $keys[] = PermissionKeyBuilder::module($slug, $permission, $scopeBusinessId);
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * @param  class-string<WebkernelModule>|null  $moduleClass
     */
    public function buildKey(string $method, mixed $subject = null, ?string $businessId = null, ?string $moduleClass = null): string
    {
        if ($moduleClass === null && $subject instanceof Model) {
            $moduleClass = $this->moduleForModel($subject);
        }

        if ($moduleClass === null) {
            return $method;
        }

        $slug = $moduleClass::moduleSlug();
        $scopedBusinessId = $moduleClass::isBusinessModule() ? $businessId : null;

        return PermissionKeyBuilder::module($slug, $method, $scopedBusinessId);
    }

    /**
     * @return class-string<WebkernelModule>|null
     */
    public function moduleForModel(Model $model): ?string
    {
        foreach ($this->modules as $moduleClass) {
            $modelClass = $this->modelClassForModule($moduleClass);

            if ($modelClass !== null && $model instanceof $modelClass) {
                return $moduleClass;
            }
        }

        return null;
    }

    /**
     * @param  class-string<WebkernelModule>  $moduleClass
     * @return class-string<Model>|null
     */
    private function modelClassForModule(string $moduleClass): ?string
    {
        if (! method_exists($moduleClass, 'modelClass')) {
            return null;
        }

        $modelClass = $moduleClass::modelClass();

        return is_string($modelClass) && is_subclass_of($modelClass, Model::class)
            ? $modelClass
            : null;
    }
}
