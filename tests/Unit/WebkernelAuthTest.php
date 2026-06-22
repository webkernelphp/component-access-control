<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webkernel\Component\AccessControl\Auth\WebkernelAuth;
use Webkernel\Component\AccessControl\Services\FilamentAuthorizationService;
use Webkernel\Component\AccessControl\Services\PrivilegeService;
use Webkernel\Component\AccessControl\Storage\SurfaceManifestStore;

final class WebkernelAuthTest extends TestCase
{
    public function test_deny_all_blocks_every_check(): void
    {
        $auth = new WebkernelAuth($this->authorizationService(), denyAll: true);

        $this->assertFalse($auth->check('page', 'App\\Filament\\Pages\\Dashboard'));
        $this->assertFalse($auth->checkClass('page', 'App\\Filament\\Pages\\Dashboard'));
    }

    public function test_allow_mode_delegates_to_authorization_service(): void
    {
        $auth = new WebkernelAuth($this->authorizationService(), denyAll: false);

        $this->assertFalse($auth->checkClass('page', 'App\\Nonexistent\\MissingPage'));
    }

    private function authorizationService(): FilamentAuthorizationService
    {
        return new FilamentAuthorizationService(
            new PrivilegeService(),
            new SurfaceManifestStore(
                new \Illuminate\Filesystem\Filesystem(),
                new \Illuminate\Cache\Repository(new \Illuminate\Cache\ArrayStore()),
            ),
        );
    }
}
