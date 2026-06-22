<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkernel\Component\AccessControl\Enums\UserOrigin;
use Webkernel\Component\AccessControl\Enums\UserPrivilegeLevel;

/**
 * Platform-level privilege assignment for a user.
 *
 * One-to-one with User. Separate from module-level RBAC roles.
 */
class UserPrivilege extends Model
{
    protected $connection = 'webkernel_primary';

    protected $table = 'user_privileges';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'user_id',
        'privilege',
        'user_origin',
        'granted_by',
    ];

    protected $casts = [
        'privilege'   => UserPrivilegeLevel::class,
        'user_origin' => UserOrigin::class,
    ];

    #[\Override]
    protected static function boot(): void
    {
        parent::boot();

        static::creating(static function (self $model): void {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = webkernel_id_generator()
                    ->makeUniqueIdentifier()
                    ->using('cuid2')
                    ->get();
            }

            if ($model->user_origin === null) {
                $model->user_origin = UserOrigin::INTERNAL;
            }

            $model->user_origin->assertCompatible($model->privilege);
        });

        static::updating(static function (self $model): void {
            $origin = $model->user_origin ?? UserOrigin::INTERNAL;
            $origin->assertCompatible($model->privilege);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model', \App\Models\User::class), 'user_id');
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model', \App\Models\User::class), 'granted_by');
    }

    // Scopes
    public function scopeForPrivilege(Builder $query, UserPrivilegeLevel|string $privilege): Builder
    {
        $value = $privilege instanceof UserPrivilegeLevel ? $privilege->value : $privilege;
        return $query->where('privilege', $value);
    }

    public function scopeForOrigin(Builder $query, UserOrigin|string $origin): Builder
    {
        $value = $origin instanceof UserOrigin ? $origin->value : $origin;
        return $query->where('user_origin', $value);
    }

    public function scopeAppOwners(Builder $query): Builder
    {
        return $query->where('privilege', UserPrivilegeLevel::APP_OWNER->value);
    }

    public function scopeSuperAdmins(Builder $query): Builder
    {
        return $query->where('privilege', UserPrivilegeLevel::SUPER_ADMIN->value);
    }

    // Helpers
    public function isAppOwner(): bool
    {
        return $this->privilege === UserPrivilegeLevel::APP_OWNER;
    }

    public function isSuperAdminOrAbove(): bool
    {
        return $this->privilege->isAtLeast(UserPrivilegeLevel::SUPER_ADMIN);
    }

    public function isExternal(): bool
    {
        return $this->user_origin === UserOrigin::EXTERNAL;
    }

    public function isSelfGranted(): bool
    {
        return $this->granted_by === null || $this->granted_by === $this->user_id;
    }
}
