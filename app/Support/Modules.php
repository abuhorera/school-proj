<?php

namespace App\Support;

use Illuminate\Routing\Route;
use Illuminate\Support\Str;

/**
 * Reads config/modules.php: which modules exist, which module a request belongs
 * to, and which action (view / create / edit / delete) a request performs.
 *
 * This is the "what" of module access. ModuleAccess is the "who".
 */
class Modules
{
    public const ACTIONS = ['view', 'create', 'edit', 'delete'];

    /** Route-name suffixes that mean "add a new record". */
    private const CREATE_SUFFIXES = ['store', 'create', 'generate', 'add', 'import', 'duplicate', 'clone'];

    /** Route-name suffixes that mean "remove a record". */
    private const DELETE_SUFFIXES = ['destroy', 'delete', 'remove', 'purge'];

    /** @return array<string, array> every module, keyed by module key. */
    public static function all(): array
    {
        return config('modules.registry', []);
    }

    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function exists(string $module): bool
    {
        return array_key_exists($module, self::all());
    }

    public static function get(string $module): ?array
    {
        return self::all()[$module] ?? null;
    }

    public static function label(string $module): string
    {
        return self::all()[$module]['label'] ?? Str::headline($module);
    }

    /** Modules a module supports, e.g. ['view'] for a read-only screen. */
    public static function actionsFor(string $module): array
    {
        return self::all()[$module]['actions'] ?? self::ACTIONS;
    }

    public static function supports(string $module, string $action): bool
    {
        return in_array($action, self::actionsFor($module), true);
    }

    /** @return array<string, array<string, array>> modules grouped by section. */
    public static function grouped(): array
    {
        $out = [];
        foreach (config('modules.groups', []) as $group => $groupLabel) {
            $out[$group] = [];
        }
        foreach (self::all() as $key => $module) {
            $out[$module['group'] ?? 'modules'][$key] = $module;
        }

        return array_filter($out);
    }

    public static function groupLabel(string $group): string
    {
        return config('modules.groups.' . $group, Str::headline($group));
    }

    /** The config defaults, as a matrix: used when nothing has been configured. */
    public static function defaultMatrix(): array
    {
        $matrix = [];
        foreach (self::all() as $key => $module) {
            // 'teacher_default' is either a bool (all actions on or off) or the
            // list of actions a teacher gets, e.g. ['view'] for read-only.
            $default = $module['teacher_default'] ?? false;
            $allowed = is_array($default) ? $default : null;

            foreach (self::ACTIONS as $action) {
                $on = $allowed === null
                    ? (bool) $default
                    : in_array($action, $allowed, true);
                $matrix[$key][$action] = $on && self::supports($key, $action);
            }
        }

        return $matrix;
    }

    /** A matrix with everything switched off. */
    public static function emptyMatrix(): array
    {
        $matrix = [];
        foreach (self::keys() as $key) {
            foreach (self::ACTIONS as $action) {
                $matrix[$key][$action] = false;
            }
        }

        return $matrix;
    }

    /** A matrix with every supported action switched on. */
    public static function fullMatrix(): array
    {
        $matrix = [];
        foreach (self::keys() as $key) {
            foreach (self::ACTIONS as $action) {
                $matrix[$key][$action] = self::supports($key, $action);
            }
        }

        return $matrix;
    }

    /**
     * Turn a compact grant list — ['exams' => '*', 'students' => ['view']] —
     * into a full matrix. Unknown modules and unsupported actions are dropped,
     * so a stale preset cannot grant something that no longer exists.
     */
    public static function expandGrants(array $grants): array
    {
        $matrix = self::emptyMatrix();

        foreach ($grants as $module => $actions) {
            if (!self::exists($module)) {
                continue;
            }
            $actions = $actions === '*' ? self::actionsFor($module) : (array) $actions;
            foreach ($actions as $action) {
                if (self::supports($module, $action)) {
                    $matrix[$module][$action] = true;
                }
            }
        }

        return $matrix;
    }

    /** The inverse of expandGrants: drop everything that is off. */
    public static function compactMatrix(array $matrix): array
    {
        $grants = [];
        foreach ($matrix as $module => $flags) {
            $on = array_keys(array_filter($flags));
            if ($on) {
                $grants[$module] = array_values($on);
            }
        }

        return $grants;
    }

    /**
     * The module a route belongs to, or null when no module claims it (the
     * dashboard, the login screen, a webhook). Controllers are matched before
     * route names because they are unambiguous; the first match wins.
     */
    public static function moduleForRoute(?Route $route): ?string
    {
        if (!$route) {
            return null;
        }

        $short = self::shortAction($route);
        $name = $route->getName();

        if ($short !== null && self::matchesAny($short, config('modules.always_allowed', []))) {
            return null;
        }

        if ($short !== null) {
            foreach (self::all() as $key => $module) {
                if (self::matchesAny($short, $module['controllers'] ?? [])) {
                    return $key;
                }
            }
        }

        if ($name !== null) {
            foreach (self::all() as $key => $module) {
                if (self::matchesAny($name, $module['routes'] ?? [])) {
                    return $key;
                }
            }
        }

        // Last resort for the handful of unnamed closure routes (aliases and
        // redirects), which have neither a controller nor a route name.
        $uri = '/' . ltrim($route->uri(), '/');
        foreach (self::all() as $key => $module) {
            if (self::matchesAny($uri, $module['uris'] ?? [])) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Which action a request performs:
     *   GET / HEAD                        → view
     *   DELETE                            → delete
     *   POST / PUT / PATCH                → create or delete when the route
     *                                       name says so, otherwise edit
     *
     * Route names carry the intent far more reliably than the verb alone in
     * this codebase, where almost every write is a POST.
     */
    public static function actionForRequest(string $httpMethod, ?string $routeName = null): string
    {
        $verb = strtoupper($httpMethod);

        if (in_array($verb, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return 'view';
        }

        if ($verb === 'DELETE') {
            return 'delete';
        }

        $segments = $routeName ? explode('.', $routeName) : [];
        $last = $segments ? end($segments) : '';

        foreach (self::DELETE_SUFFIXES as $suffix) {
            if ($last === $suffix || Str::contains($routeName ?? '', '.' . $suffix . '.')) {
                return 'delete';
            }
        }

        foreach (self::CREATE_SUFFIXES as $suffix) {
            if ($last === $suffix) {
                return 'create';
            }
        }

        return 'edit';
    }

    /** "FeeController@storePayment" for a controller route, null for closures. */
    public static function shortAction(Route $route): ?string
    {
        $action = $route->getActionName();
        if (!str_contains($action, '@')) {
            return null;
        }
        [$class, $method] = explode('@', $action, 2);

        return class_basename($class) . '@' . $method;
    }

    /**
     * True when $subject matches any of the glob patterns. Patterns use the
     * same '*' wildcard as config/permissions.php.
     */
    private static function matchesAny(string $subject, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (Str::is($pattern, $subject)) {
                return true;
            }
        }

        return false;
    }
}
