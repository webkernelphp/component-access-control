<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Discovery;

use Webkernel\Component\AccessControl\Registry\PermissionKeyBuilder;

readonly class FilamentSurface
{
    /**
     * @param  list<string>  $actions
     */
    public function __construct(
        public string $panelId,
        public FilamentSurfaceType $type,
        public string $class,
        public string $slug,
        public array $actions,
        public ?string $parentClass = null,
        public ?string $label = null,
    ) {}

    /**
     * @return list<string>
     */
    public function permissionKeys(): array
    {
        return array_map(
            fn (string $action): string => PermissionKeyBuilder::filament(
                panelId: $this->panelId,
                type: $this->type,
                slug: $this->slug,
                action: $action,
                parentSlug: $this->parentClass !== null
                    ? PermissionKeyBuilder::slugFromClass($this->parentClass)
                    : null,
            ),
            $this->actions,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'panel_id' => $this->panelId,
            'type' => $this->type->value,
            'class' => $this->class,
            'slug' => $this->slug,
            'actions' => $this->actions,
            'parent_class' => $this->parentClass,
            'label' => $this->label,
            'permissions' => $this->permissionKeys(),
        ];
    }
}
