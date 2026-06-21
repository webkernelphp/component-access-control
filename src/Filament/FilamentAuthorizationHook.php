<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Filament;

use Filament\Clusters\Cluster;
use Filament\Pages\Page;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Widgets\Widget;
use Livewire\ComponentHook;
use Webkernel\Component\AccessControl\Auth\FilamentComponentType;
use Webkernel\Component\AccessControl\Auth\WebkernelAuth;

/**
 * Runtime gate for every Filament Livewire surface (page, widget, resource page, cluster).
 *
 * Static canAccess() / canView() on third-party classes cannot be DI-patched;
 * this hook enforces webkernel_auth() at mount/hydrate time instead.
 */
final class FilamentAuthorizationHook extends ComponentHook
{
    public function skip(): bool
    {
        return $this->resolveType($this->component) === null;
    }

    public function boot(): void
    {
        $this->enforce();
    }

    public function mount(...$params): void
    {
        $this->enforce();
    }

    public function hydrate($memo): void
    {
        $this->enforce();
    }

    private function enforce(): void
    {
        $type = $this->resolveType($this->component);

        if ($type === null) {
            return;
        }

        $auth = app(WebkernelAuth::class);

        abort_unless(
            $auth->checkClass($type, $this->component::class),
            403,
            'Access denied by Webkernel access control.',
        );
    }

    private function resolveType(object $component): ?FilamentComponentType
    {
        if ($component instanceof Widget) {
            return FilamentComponentType::Widget;
        }

        if ($component instanceof Cluster) {
            return FilamentComponentType::Cluster;
        }

        if ($component instanceof ResourcePage) {
            return FilamentComponentType::Resource;
        }

        if ($component instanceof Page) {
            return FilamentComponentType::Page;
        }

        return null;
    }
}
