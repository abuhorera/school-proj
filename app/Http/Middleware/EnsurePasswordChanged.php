<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Forces accounts flagged with must_change_password (such as newly provisioned
 * student or parent accounts) to choose their own password before opening portal pages.
 */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->isPortalUser() && $user->must_change_password) {
            if (!$request->routeIs('portal.password.*') && !$request->routeIs('logout')) {
                return redirect()->route('portal.password.edit')
                    ->with('warning', 'For your security, please set a new password before continuing.');
            }
        }

        return $next($request);
    }
}
