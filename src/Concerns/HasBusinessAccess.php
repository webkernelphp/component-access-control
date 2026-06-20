<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Concerns;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Webkernel\Component\AccessControl\Models\UserBusinessAccess;

/**
 * Add this trait to your User model to get access to business administration scopes.
 */
trait HasBusinessAccess
{
    public function businessAccess(): HasMany
    {
        return $this->hasMany(UserBusinessAccess::class, 'user_id');
    }
}
