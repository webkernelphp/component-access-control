<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Bootstrap;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Webkernel\Component\AccessControl\Enums\UserPrivilegeLevel;
use Webkernel\Component\AccessControl\Models\UserPrivilege;
use Webkernel\Component\Config\Platform\PlatformConfigStore;

final readonly class PlatformOwnerBootstrapper
{
    public function __construct(
        private PlatformConfigStore $platformConfig,
    ) {}

    public function ensure(): void
    {
        if (! $this->platformIsMarkedInstalled()) {
            return;
        }

        if (! function_exists('webkernel_id_generator')) {
            return;
        }

        $bootstrap = $this->platformConfig->bootstrap();

        if (($bootstrap['ensure_owner'] ?? true) !== true) {
            return;
        }

        if (! $this->databaseReady()) {
            return;
        }

        if ($this->hasAppOwner()) {
            return;
        }

        $ownerConfig = is_array($bootstrap['owner'] ?? null) ? $bootstrap['owner'] : [];
        $userModel = config('auth.providers.users.model');

        if (! is_string($userModel) || ! class_exists($userModel)) {
            return;
        }

        $user = $this->resolveOwnerUser($userModel, $ownerConfig);

        if (!$user instanceof \Illuminate\Contracts\Auth\Authenticatable) {
            return;
        }

        if (! method_exists($user, 'bootstrapAsAppOwner')) {
            return;
        }

        $user->bootstrapAsAppOwner();
    }

    private function databaseReady(): bool
    {
        try {
            $connection = config('access-control.connection', 'webkernel_primary');

            return Schema::connection($connection)->hasTable('user_privileges')
                && Schema::connection($connection)->hasTable('users');
        } catch (\Throwable) {
            return false;
        }
    }

    private function hasAppOwner(): bool
    {
        return UserPrivilege::query()
            ->where('privilege', UserPrivilegeLevel::APP_OWNER->value)
            ->exists();
    }

    private function platformIsMarkedInstalled(): bool
    {
        return ($this->platformConfig->read()['installed'] ?? false) === true;
    }

    /**
     * @param  class-string<Authenticatable>  $userModel
     * @param  array<string, mixed>  $ownerConfig
     */
    private function resolveOwnerUser(string $userModel, array $ownerConfig): ?Authenticatable
    {
        $existing = $userModel::query()->orderBy('id')->first();

        if ($existing instanceof Authenticatable) {
            return $existing;
        }

        $email = (string) ($ownerConfig['email'] ?? '');
        $name = (string) ($ownerConfig['name'] ?? '');

        if ($email === '' || $name === '') {
            return null;
        }

        $password = $this->resolvePassword($ownerConfig);

        if ($password === null) {
            return null;
        }

        /** @var Authenticatable $created */
        $created = $userModel::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        return $created;
    }

    /**
     * @param  array<string, mixed>  $ownerConfig
     */
    private function resolvePassword(array $ownerConfig): ?string
    {
        $envKey = (string) ($ownerConfig['password_env'] ?? 'WEBKERNEL_OWNER_PASSWORD');
        $password = env($envKey);

        if (is_string($password) && $password !== '') {
            return $password;
        }

        if (app()->environment('local')) {
            return 'password';
        }

        return null;
    }
}
