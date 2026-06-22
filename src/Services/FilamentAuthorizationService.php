<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Services;

use Filament\Facades\Filament;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Contracts\Auth\Authenticatable;
use Webkernel\Component\AccessControl\Auth\FilamentComponentType;
use Webkernel\Component\AccessControl\Discovery\FilamentSurfaceType;
use Webkernel\Component\AccessControl\Registry\PermissionKeyBuilder;
use Webkernel\Component\AccessControl\Storage\SurfaceManifestStore;

final class FilamentAuthorizationService
{
    public function __construct(
        private readonly PrivilegeService $privilegeService,
        private readonly SurfaceManifestStore $manifestStore,
    ) {}

    public function check(
        FilamentComponentType|string $type,
        string $namespaceOrClass,
        ?string $directory = null,
        ?Authenticatable $user = null,
    ): bool {
        if (config('access-control.deny_all', false)) {
            return false;
        }

        $user ??= Filament::auth()->user();

        if ($user === null) {
            return false;
        }

        if ($this->privilegeService->bypassesRbac($user)) {
            return true;
        }

        if ($directory === null) {
            return $this->checkClass($type, $namespaceOrClass, $user);
        }

        return $this->checkDiscoveredSurface($type, $namespaceOrClass, $directory, $user);
    }

    public function checkClass(
        FilamentComponentType|string $type,
        string $class,
        ?Authenticatable $user = null,
    ): bool {
        if (config('access-control.deny_all', false)) {
            return false;
        }

        if (! class_exists($class)) {
            return false;
        }

        $user ??= Filament::auth()->user();

        if ($user === null) {
            return false;
        }

        if ($this->privilegeService->bypassesRbac($user)) {
            return true;
        }

        $manifest = $this->manifestStore->read();
        $indexed = is_array($manifest) ? ($manifest['class_index'][$class] ?? null) : null;

        if (is_array($indexed)) {
            $permission = $indexed['permission'] ?? null;

            if (is_string($permission) && $this->userHasPermission($user, $permission)) {
                return true;
            }
        }

        return $this->checkResolvedPermission($type, $class, $user);
    }

    private function checkDiscoveredSurface(
        FilamentComponentType|string $type,
        string $namespace,
        string $directory,
        Authenticatable $user,
    ): bool {
        $panel = Filament::getCurrentPanel();

        if ($panel === null) {
            return false;
        }

        $surfaceType = $this->mapComponentType($type);
        $slug = PermissionKeyBuilder::slugFromClass(basename(str_replace('\\', '/', $namespace)));

        $permission = PermissionKeyBuilder::filament(
            panelId: $panel->getId(),
            type: $surfaceType,
            slug: $slug,
            action: $this->defaultActionFor($surfaceType),
        );

        return $this->userHasPermission($user, $permission);
    }

    private function checkResolvedPermission(
        FilamentComponentType|string $type,
        string $class,
        Authenticatable $user,
    ): bool {
        $panel = Filament::getCurrentPanel();

        if ($panel === null) {
            return false;
        }

        $surfaceType = $this->mapComponentType($type);
        $slug = PermissionKeyBuilder::slugFromClass($class);
        $parentSlug = null;

        if (is_subclass_of($class, ResourcePage::class)) {
            $surfaceType = FilamentSurfaceType::ResourcePage;
            $resourceClass = $class::getResource();

            if (is_string($resourceClass)) {
                $parentSlug = PermissionKeyBuilder::slugFromClass($resourceClass);
            }
        }

        if (is_subclass_of($class, RelationManager::class)) {
            $surfaceType = FilamentSurfaceType::RelationManager;
        }

        $permission = PermissionKeyBuilder::filament(
            panelId: $panel->getId(),
            type: $surfaceType,
            slug: $slug,
            action: $this->defaultActionFor($surfaceType),
            parentSlug: $parentSlug,
        );

        return $this->userHasPermission($user, $permission);
    }

    private function userHasPermission(Authenticatable $user, string $permission): bool
    {
        if (method_exists($user, 'hasPermissionTo')) {
            return $user->hasPermissionTo($permission);
        }

        return false;
    }

    private function mapComponentType(FilamentComponentType|string $type): FilamentSurfaceType
    {
        $value = $type instanceof FilamentComponentType ? $type->value : $type;

        return match ($value) {
            'widget' => FilamentSurfaceType::Widget,
            'cluster' => FilamentSurfaceType::Cluster,
            'resource' => FilamentSurfaceType::Resource,
            default => FilamentSurfaceType::Page,
        };
    }

    private function defaultActionFor(FilamentSurfaceType $type): string
    {
        return match ($type) {
            FilamentSurfaceType::Widget => (string) config('access-control.filament.widget_action', 'view'),
            FilamentSurfaceType::Cluster,
            FilamentSurfaceType::Page,
            FilamentSurfaceType::ResourcePage,
            FilamentSurfaceType::Panel => (string) config('access-control.filament.page_action', 'access'),
            FilamentSurfaceType::Resource => 'viewAny',
            FilamentSurfaceType::RelationManager => 'viewAny',
        };
    }
}
