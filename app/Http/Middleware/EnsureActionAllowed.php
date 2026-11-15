<?php

namespace App\Http\Middleware;

use App\Support\Permissions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Checks the signed-in user's role against config/permissions.php for the
 * controller action being called. Actions no rule covers pass through.
 */
class EnsureActionAllowed
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $ability = Permissions::abilityForRoute($request->route(), $request->method());

        if ($user && $ability && Gate::forUser($user)->denies($ability)) {
            $role = config('permissions.labels.' . Permissions::normaliseRole($user->role), $user->role);
            abort(403, "Your role ({$role}) does not allow this ({$ability}). Ask a school admin if you need access.");
        }

        return $next($request);
    }
}
