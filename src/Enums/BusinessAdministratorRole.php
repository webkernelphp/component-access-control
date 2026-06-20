<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Enums;

enum BusinessAdministratorRole: string
{
    case BUSINESS_OWNER   = 'business-owner';
    case BUSINESS_ADMIN   = 'business-admin';
    case BUSINESS_MANAGER = 'business-manager';
    case BUSINESS_AUDITOR = 'business-auditor';

    public function label(): string
    {
        return match ($this) {
            self::BUSINESS_OWNER   => 'Business Owner',
            self::BUSINESS_ADMIN   => 'Business Administrator',
            self::BUSINESS_MANAGER => 'Business Manager',
            self::BUSINESS_AUDITOR => 'Business Auditor',
        };
    }
}
