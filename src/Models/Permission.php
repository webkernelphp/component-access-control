<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    protected $connection;

    public function __construct(array $attributes = [])
    {
        $this->connection = (string) config('access-control.connection', 'webkernel_primary');

        parent::__construct($attributes);
    }

    #[\Override]
    public function getConnectionName(): ?string
    {
        return $this->connection ?? (string) config('access-control.connection', 'webkernel_primary');
    }
}
