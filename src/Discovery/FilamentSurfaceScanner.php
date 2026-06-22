<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Discovery;

use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Resources\RelationManagers\RelationGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\RelationManagers\RelationManagerConfiguration;
use Filament\Resources\Resource;
use Filament\Widgets\WidgetConfiguration;
use Webkernel\Component\AccessControl\Registry\PermissionKeyBuilder;

final class FilamentSurfaceScanner
{
    /**
     * @return list<FilamentSurface>
     */
    public function scan(): array
    {
        $surfaces = [];

        foreach (Filament::getPanels() as $panel) {
            $panelId = $panel->getId();
            $surfaces = array_merge($surfaces, $this->scanPanel($panel, $panelId));
        }

        return $surfaces;
    }

    /**
     * @return list<FilamentSurface>
     */
    private function scanPanel(Panel $panel, string $panelId): array
    {
        $surfaces = [];

        $surfaces[] = new FilamentSurface(
            panelId: $panelId,
            type: FilamentSurfaceType::Panel,
            class: $panel::class,
            slug: $panelId,
            actions: ['access'],
            label: 'Panel ' . $panelId,
        );

        foreach ($panel->getPages() as $pageClass) {
            if (! class_exists($pageClass)) {
                continue;
            }

            $surfaces[] = new FilamentSurface(
                panelId: $panelId,
                type: FilamentSurfaceType::Page,
                class: $pageClass,
                slug: PermissionKeyBuilder::slugFromClass($pageClass),
                actions: [(string) config('access-control.filament.page_action', 'access')],
                label: $this->labelForClass($pageClass),
            );
        }

        foreach ($panel->getClusters() as $clusterClass) {
            if (! class_exists($clusterClass)) {
                continue;
            }

            $surfaces[] = new FilamentSurface(
                panelId: $panelId,
                type: FilamentSurfaceType::Cluster,
                class: $clusterClass,
                slug: PermissionKeyBuilder::slugFromClass($clusterClass),
                actions: [(string) config('access-control.filament.cluster_action', 'access')],
                label: $this->labelForClass($clusterClass),
            );
        }

        foreach ($panel->getResources() as $resourceClass) {
            if (! is_subclass_of($resourceClass, Resource::class)) {
                continue;
            }

            $resourceSlug = PermissionKeyBuilder::slugFromClass($resourceClass);

            $surfaces[] = new FilamentSurface(
                panelId: $panelId,
                type: FilamentSurfaceType::Resource,
                class: $resourceClass,
                slug: $resourceSlug,
                actions: $this->resourceActions(),
                label: $this->labelForClass($resourceClass),
            );

            foreach ($resourceClass::getPages() as $pageName => $registration) {
                $pageClass = $registration->getPage();

                if (! class_exists($pageClass)) {
                    continue;
                }

                $surfaces[] = new FilamentSurface(
                    panelId: $panelId,
                    type: FilamentSurfaceType::ResourcePage,
                    class: $pageClass,
                    slug: (string) $pageName,
                    actions: [(string) config('access-control.filament.resource_page_action', 'access')],
                    parentClass: $resourceClass,
                    label: $this->labelForClass($pageClass),
                );
            }

            foreach ($this->flattenRelations($resourceClass::getRelations()) as $relationManagerClass) {
                $surfaces[] = new FilamentSurface(
                    panelId: $panelId,
                    type: FilamentSurfaceType::RelationManager,
                    class: $relationManagerClass,
                    slug: PermissionKeyBuilder::slugFromClass($relationManagerClass),
                    actions: $this->relationManagerActions(),
                    parentClass: $resourceClass,
                    label: $this->labelForClass($relationManagerClass),
                );
            }
        }

        foreach ($panel->getWidgets() as $widget) {
            $widgetClass = $this->normalizeWidgetClass($widget);

            if (! class_exists($widgetClass)) {
                continue;
            }

            $surfaces[] = new FilamentSurface(
                panelId: $panelId,
                type: FilamentSurfaceType::Widget,
                class: $widgetClass,
                slug: PermissionKeyBuilder::slugFromClass($widgetClass),
                actions: [(string) config('access-control.filament.widget_action', 'view')],
                label: $this->labelForClass($widgetClass),
            );
        }

        return $surfaces;
    }

    /**
     * @param  array<int, class-string<RelationManager>|RelationGroup|RelationManagerConfiguration>  $relations
     * @return list<class-string<RelationManager>>
     */
    private function flattenRelations(array $relations): array
    {
        $managers = [];

        foreach ($relations as $relation) {
            if ($relation instanceof RelationGroup) {
                foreach ($relation->getManagers() as $manager) {
                    $managers[] = $this->normalizeRelationManagerClass($manager);
                }

                continue;
            }

            $managers[] = $this->normalizeRelationManagerClass($relation);
        }

        return array_values(array_unique(array_filter($managers)));
    }

    private function normalizeRelationManagerClass(
        RelationManager|RelationManagerConfiguration|string $relation,
    ): ?string {
        if ($relation instanceof RelationManagerConfiguration) {
            return $relation->relationManager;
        }

        return is_string($relation) ? $relation : $relation::class;
    }

    private function normalizeWidgetClass(string|WidgetConfiguration $widget): string
    {
        if ($widget instanceof WidgetConfiguration) {
            return $widget->widget;
        }

        return $widget;
    }

    /**
     * @return list<string>
     */
    private function resourceActions(): array
    {
        /** @var list<string> $actions */
        $actions = config('access-control.filament.resource_actions', []);

        return $actions;
    }

    /**
     * @return list<string>
     */
    private function relationManagerActions(): array
    {
        /** @var list<string> $actions */
        $actions = config('access-control.filament.relation_manager_actions', []);

        return $actions;
    }

    private function labelForClass(string $class): string
    {
        if (method_exists($class, 'getNavigationLabel')) {
            $label = $class::getNavigationLabel();

            if (is_string($label) && $label !== '') {
                return $label;
            }
        }

        if (method_exists($class, 'getLabel')) {
            $label = $class::getLabel();

            if (is_string($label) && $label !== '') {
                return $label;
            }
        }

        return class_basename($class);
    }
}
