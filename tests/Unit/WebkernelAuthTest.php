<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webkernel\Component\AccessControl\Auth\WebkernelAuth;

final class WebkernelAuthTest extends TestCase
{
    public function test_deny_all_blocks_every_check(): void
    {
        $auth = new WebkernelAuth(denyAll: true);

        $this->assertFalse($auth->check('page', 'App\\Filament\\Pages\\Dashboard'));
        $this->assertFalse($auth->check('widget', 'Some\\Namespace', '/some/dir'));
    }

    public function test_allow_mode_permits_checks(): void
    {
        $auth = new WebkernelAuth(denyAll: false);

        $this->assertTrue($auth->check('page', 'Some\\Namespace', '/some/dir'));
    }
}
