<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        $allowed = collect($permissions)->contains(
            fn (string $permission): bool => $user?->hasPermission($permission) ?? false,
        );

        abort_unless($allowed, 403);

        return $next($request);
    }
}
