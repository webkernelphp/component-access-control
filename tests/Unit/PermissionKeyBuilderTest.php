<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webkernel\Component\AccessControl\Discovery\FilamentSurfaceType;
use Webkernel\Component\AccessControl\Registry\PermissionKeyBuilder;

final class PermissionKeyBuilderTest extends TestCase
{
    public function test_filament_permission_key(): void
    {
        $key = PermissionKeyBuilder::filament(
            panelId: 'system',
            type: FilamentSurfaceType::Page,
            slug: 'dashboard',
            action: 'access',
        );

        $this->assertSame('filament.system.page.dashboard.access', $key);
    }

    public function test_module_permission_key_with_business_scope(): void
    {
        $key = PermissionKeyBuilder::module('payroll', 'Export', '01BUSINESS');

        $this->assertSame('payroll::Export@business:01BUSINESS', $key);
    }

    public function test_module_permission_key_platform_scope(): void
    {
        $key = PermissionKeyBuilder::module('platform-logs', 'view');

        $this->assertSame('platform-logs::view@platform', $key);
    }
}
