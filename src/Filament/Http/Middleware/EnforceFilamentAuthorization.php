<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Filament\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Webkernel\Component\AccessControl\Auth\WebkernelAuth;

/**
 * Blocks authenticated Filament panel traffic when deny-all mode is active.
 */
final class EnforceFilamentAuthorization
{
    public function handle(Request $request, Closure $next): Response
    {
        $auth = app(WebkernelAuth::class);

        if (! $auth->deniesAll()) {
            return $next($request);
        }

        // Guest routes (login, register, password reset) must stay reachable.
        if (! Filament::auth()->check()) {
            return $next($request);
        }

        abort(403, 'Access denied by Webkernel access control.');
    }
}
