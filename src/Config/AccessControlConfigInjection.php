<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Config;

use Webkernel\Component\Config\Contracts\InjectsConfig;

final class AccessControlConfigInjection implements InjectsConfig
{
    public function configScope(): string
    {
        return 'access-control';
    }

    /**
     * @return array<string, mixed>
     */
    public function configValues(): array
    {
        $config = require dirname(__DIR__, 2) . '/config/access-control.php';

        $values = [];

        foreach ($config as $key => $value) {
            $values['access-control.' . $key] = $value;
        }

        $values['permission.models.permission'] = \Webkernel\Component\AccessControl\Models\Permission::class;
        $values['permission.models.role'] = \Webkernel\Component\AccessControl\Models\Role::class;
        $values['permission.table_names.permissions'] = $config['tables']['permissions'];
        $values['permission.table_names.roles'] = $config['tables']['roles'];
        $values['permission.table_names.model_has_permissions'] = $config['tables']['model_has_permissions'];
        $values['permission.table_names.model_has_roles'] = $config['tables']['model_has_roles'];
        $values['permission.table_names.role_has_permissions'] = $config['tables']['role_has_permissions'];
        $values['permission.teams'] = false;
        $values['permission.cache.expiration_time'] = \DateInterval::createFromDateString('24 hours');

        return $values;
    }
}
