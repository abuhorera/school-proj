<?php

namespace App\Http\Middleware;

use App\Support\ModuleAccess;
use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;

/**
 * Stops a module-managed user (a teacher) from reaching a module the admin has
 * not granted them, and from writing where they only have read access.
 *
 * Runs after EnsureActionAllowed: role abilities (money) are checked first,
 * then the per-user module grants. A route no module claims — the dashboard,
 * sign-out — passes through.
 */
class EnsureModuleAllowed
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $route = $request->route();
        $module = Modules::moduleForRoute($route);

        if ($user && $user->isPortalUser()) {
            if ($module === null) {
                return $next($request);
            }

            abort(403, 'Students and Parents can only access their own portal screens.');
        }

        if (!$user || !ModuleAccess::isManaged($user)) {
            return $next($request);
        }

        if ($module === null) {
            return $next($request);
        }

        $action = Modules::actionForRequest($request->method(), $route?->getName());

        if (ModuleAccess::allows($user, $module, $action)) {
            return $next($request);
        }

        abort(403, $this->message($user, $module, $action));
    }

    private function message($user, string $module, string $action): string
    {
        $label = Modules::label($module);
        $role = $user->role_label;

        if (!ModuleAccess::allows($user, $module, 'view')) {
            return "{$label} is not part of your access. Your {$role} account has not been granted this module — ask a school admin to open it for you.";
        }

        $verb = config('modules.actions.' . $action . '.label', $action);

        return "You can view {$label} but not {$verb} in it. Ask a school admin to grant you “{$verb}” on {$label}.";
    }
}
