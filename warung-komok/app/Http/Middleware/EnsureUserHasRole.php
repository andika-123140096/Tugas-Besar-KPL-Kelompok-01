<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $allowed = array_map(fn (string $role): ?UserRole => UserRole::tryFrom($role), $roles);
        abort_unless($user instanceof User && ! $user->isLocked() && in_array($user->role, $allowed, true), 403);

        return $next($request);
    }
}
