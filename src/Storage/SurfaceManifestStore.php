<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Storage;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Filesystem\Filesystem;
use Webkernel\Component\AccessControl\Discovery\FilamentSurface;

final class SurfaceManifestStore
{
    public function __construct(
        private readonly Filesystem $files,
        private readonly CacheRepository $cache,
    ) {}

    public function path(): string
    {
        return (string) config('access-control.manifest.path');
    }

    /**
     * @param  list<FilamentSurface>  $surfaces
     * @param  list<string>  $modulePermissions
     */
    public function write(array $surfaces, array $modulePermissions): string
    {
        $surfaceData = array_map(
            static fn (FilamentSurface $surface): array => $surface->toArray(),
            $surfaces,
        );

        $classIndex = [];

        foreach ($surfaces as $surface) {
            $primaryPermission = $surface->permissionKeys()[0] ?? null;

            if ($primaryPermission === null) {
                continue;
            }

            $classIndex[$surface->class] = [
                'panel_id' => $surface->panelId,
                'type' => $surface->type->value,
                'permission' => $primaryPermission,
                'permissions' => $surface->permissionKeys(),
            ];
        }

        $payload = [
            'generated_at' => now()->toIso8601String(),
            'hash' => $this->computeHash($surfaceData, $modulePermissions),
            'surfaces' => $surfaceData,
            'module_permissions' => $modulePermissions,
            'class_index' => $classIndex,
        ];

        $directory = dirname($this->path());

        if (! $this->files->isDirectory($directory)) {
            $this->files->makeDirectory($directory, 0755, true);
        }

        $this->files->put(
            $this->path(),
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT),
        );

        $cacheKey = (string) config('access-control.manifest.cache_key');
        $this->cache->put($cacheKey, $payload, (int) config('access-control.manifest.cache_ttl', 3600));

        return $payload['hash'];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function read(): ?array
    {
        $cacheKey = (string) config('access-control.manifest.cache_key');
        $cached = $this->cache->get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        if (! $this->files->exists($this->path())) {
            return null;
        }

        $decoded = json_decode($this->files->get($this->path()), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            return null;
        }

        $this->cache->put($cacheKey, $decoded, (int) config('access-control.manifest.cache_ttl', 3600));

        return $decoded;
    }

    public function currentHash(): ?string
    {
        $manifest = $this->read();

        return is_array($manifest) ? ($manifest['hash'] ?? null) : null;
    }

    public function forget(): void
    {
        $this->cache->forget((string) config('access-control.manifest.cache_key'));

        if ($this->files->exists($this->path())) {
            $this->files->delete($this->path());
        }
    }

    /**
     * @param  list<array<string, mixed>>  $surfaces
     * @param  list<string>  $modulePermissions
     */
    public function computeHash(array $surfaces, array $modulePermissions): string
    {
        return hash('sha256', json_encode([
            'surfaces' => $surfaces,
            'module_permissions' => $modulePermissions,
        ], JSON_THROW_ON_ERROR));
    }
}
