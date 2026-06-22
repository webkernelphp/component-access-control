<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Contracts;

interface BelongsToBusiness
{
    public function getBusinessId(): ?string;
}
