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
 * this hook enforces webkernel_auth() only for surfaces that opt in via usesAccessControl().
 */
final class FilamentAuthorizationHook extends ComponentHook
{
    public function skip(): bool
    {
        return ! $this->shouldEnforce();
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
        if (! $this->shouldEnforce()) {
            return;
        }

        $type = $this->resolveType($this->component);

        if (!$type instanceof \Webkernel\Component\AccessControl\Auth\FilamentComponentType) {
            return;
        }

        $auth = app(WebkernelAuth::class);

        abort_unless(
            $auth->checkClass($type, $this->component::class),
            403,
            'Access denied by Webkernel access control.',
        );
    }

    private function shouldEnforce(): bool
    {
        $class = $this->component::class;

        return method_exists($class, 'usesAccessControl') && $class::usesAccessControl();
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
