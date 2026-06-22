<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkernel\Component\Business\Models\Business;
use Webkernel\Component\AccessControl\Enums\BusinessAdministratorRole;

/**
 * Tracks platform users' administrative access to specific businesses.
 *
 * Separate dimension from UserPrivilege (platform level) and module RBAC.
 */
class UserBusinessAccess extends Model
{
    protected $connection = 'webkernel_primary';

    protected $table = 'user_business_access';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'user_id',
        'business_id',
        'role_per_business',
        'is_primary',
    ];

    protected $casts = [
        'role_per_business' => BusinessAdministratorRole::class,
        'is_primary'        => 'boolean',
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
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model', \App\Models\User::class), 'user_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function scopeForUser(Builder $query, string $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForBusiness(Builder $query, string $businessId): Builder
    {
        return $query->where('business_id', $businessId);
    }

    public function scopePrimary(Builder $query): Builder
    {
        return $query->where('is_primary', true);
    }
}
