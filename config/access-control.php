<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Deny all Filament component access
    |--------------------------------------------------------------------------
    |
    | When true, every webkernel_auth() check returns false. Useful to verify
    | that the runtime authorization layer is wired correctly.
    |
    */

    'deny_all' => env('WEBKERNEL_ACCESS_DENY_ALL', true),
];
