<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Concerns;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Webkernel\Component\AccessControl\Enums\UserOrigin;
use Webkernel\Component\AccessControl\Enums\UserPrivilegeLevel;
use Webkernel\Component\AccessControl\Models\UserPrivilege;

/**
 * Add this trait to your User model (App\Models\User or Webkernel\Models\User).
 *
 * Provides platform-level privilege checks and grants.
 */
trait HasPrivilegeLevel
{
    public function privilegeRelation(): HasOne
    {
        return $this->hasOne(UserPrivilege::class, 'user_id');
    }

    public function getPrivilegeLevel(): ?UserPrivilegeLevel
    {
        return $this->privilegeRelation?->privilege;
    }

    public function getPrivilegeOrigin(): ?UserOrigin
    {
        return $this->privilegeRelation?->user_origin;
    }

    public function isAppOwner(): bool
    {
        return $this->getPrivilegeLevel() === UserPrivilegeLevel::APP_OWNER;
    }

    public function isSuperAdmin(): bool
    {
        $level = $this->getPrivilegeLevel();
        return $level !== null && $level->isAtLeast(UserPrivilegeLevel::SUPER_ADMIN);
    }

    public function isExternal(): bool
    {
        return $this->getPrivilegeOrigin() === UserOrigin::EXTERNAL;
    }

    public function hasPrivilege(UserPrivilegeLevel $level): bool
    {
        return $this->getPrivilegeLevel() === $level;
    }

    public function hasPrivilegeOrAbove(UserPrivilegeLevel $level): bool
    {
        $current = $this->getPrivilegeLevel();
        if ($current === null) {
            return false;
        }
        return $current === $level || $current->isAbove($level);
    }

    public function grantPrivilege(
        UserPrivilegeLevel $level,
        ?self $grantedBy = null,
        UserOrigin $origin = UserOrigin::INTERNAL,
    ): UserPrivilege {
        $origin->assertCompatible($level);

        $grantedById = $grantedBy instanceof \Webkernel\Component\AccessControl\Concerns\HasPrivilegeLevel ? $grantedBy->getKey() : $this->getKey();

        /** @var UserPrivilege|null $existing */
        $existing = $this->privilegeRelation()->first();

        if ($existing !== null) {
            $existing->fill([
                'privilege'   => $level,
                'user_origin' => $origin,
                'granted_by'  => $grantedById,
            ])->save();

            $this->setRelation('privilegeRelation', $existing->fresh());
            return $existing;
        }

        $record = $this->privilegeRelation()->create([
            'privilege'   => $level,
            'user_origin' => $origin,
            'granted_by'  => $grantedById,
        ]);

        $this->setRelation('privilegeRelation', $record);

        return $record;
    }

    public function revokePrivilege(): bool
    {
        $deleted = $this->privilegeRelation()->delete();
        $this->unsetRelation('privilegeRelation');
        return (bool) $deleted;
    }

    public function bootstrapAsAppOwner(): UserPrivilege
    {
        return $this->grantPrivilege(
            level: UserPrivilegeLevel::APP_OWNER,
            grantedBy: null,
            origin: UserOrigin::INTERNAL,
        );
    }
}
