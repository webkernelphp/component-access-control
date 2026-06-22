<?php

declare(strict_types=1);

return [

    'connection' => env('ACCESS_CONTROL_DB_CONNECTION', 'webkernel_primary'),

    'deny_all' => env('WEBKERNEL_ACCESS_DENY_ALL', false),

    'super_admin_bypass' => env('ACCESS_CONTROL_SUPER_ADMIN_BYPASS', true),

    /*
    |--------------------------------------------------------------------------
    | Permission sync strategy
    |--------------------------------------------------------------------------
    | boot     — scan and sync on every application boot (no artisan required)
    | manifest — sync only when the filesystem manifest hash changes
    */
    'sync_strategy' => env('ACCESS_CONTROL_SYNC', 'boot'),

    'manifest' => [
        'path' => base_path('bootstrap/cache/webkernel/access-manifest.json'),
        'cache_key' => 'access-control:manifest',
        'cache_ttl' => 3600,
    ],

    'filament' => [
        'resource_actions' => [
            'viewAny', 'view', 'create', 'update', 'delete',
            'deleteAny', 'restore', 'restoreAny', 'forceDelete', 'forceDeleteAny',
            'reorder', 'replicate',
        ],
        'relation_manager_actions' => [
            'viewAny', 'view', 'create', 'update', 'delete', 'deleteAny',
            'associate', 'attach', 'detach', 'dissociate', 'reorder',
        ],
        'page_action' => 'access',
        'widget_action' => 'view',
        'cluster_action' => 'access',
        'resource_page_action' => 'access',
    ],

    'business_context_resolvers' => [
        \Webkernel\Component\AccessControl\Resolvers\ModelBusinessResolver::class,
        \Webkernel\Component\AccessControl\Resolvers\FilamentTenantResolver::class,
        \Webkernel\Component\AccessControl\Resolvers\RouteParameterResolver::class,
        \Webkernel\Component\AccessControl\Resolvers\SessionBusinessResolver::class,
    ],

    'audit_log' => [
        'enabled' => env('ACCESS_CONTROL_AUDIT', true),
        'table' => 'access_audit_log',
    ],

    'tables' => [
        'permissions' => 'permissions',
        'roles' => 'roles',
        'model_has_permissions' => 'model_has_permissions',
        'model_has_roles' => 'model_has_roles',
        'role_has_permissions' => 'role_has_permissions',
        'user_privileges' => 'user_privileges',
        'user_business_access' => 'user_business_access',
        'business_modules' => 'business_modules',
    ],

    'guard' => 'web',

];
