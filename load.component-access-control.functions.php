<?php

declare(strict_types=1);

use Webkernel\Component\AccessControl\Auth\WebkernelAuth;

if (! function_exists('webkernel_auth')) {
    /**
     * Check whether the current actor may access a Filament component.
     *
     * @param  string       $type                page|widget|resource|cluster
     * @param  string       $namespaceOrClass    FQCN, or __NAMESPACE__ when $directory is set
     * @param  string|null  $directory           __DIR__ of the component class file
     */
    function webkernel_auth(string $type, string $namespaceOrClass, ?string $directory = null): bool
    {
        return app(WebkernelAuth::class)->check($type, $namespaceOrClass, $directory);
    }
}
