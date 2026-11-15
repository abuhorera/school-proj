<?php

namespace App\Support;

use Illuminate\Routing\Route;
use Illuminate\Support\Str;

/**
 * Reads config/permissions.php: which abilities a role has, and which ability a
 * controller action needs.
 */
class Permissions
{
    /** Every ability named in the action rules. */
    public static function abilities(): array
    {
        return array_keys(config('permissions.actions', []));
    }

    /** Normalised role key, e.g. "School Admin" / "school_admin" → "SCHOOL_ADMIN". */
    public static function normaliseRole(?string $role): string
    {
        $key = strtoupper(str_replace([' ', '-'], '_', trim((string) $role)));

        return array_key_exists($key, config('permissions.roles', []))
            ? $key
            : config('permissions.fallback_role', 'TEACHER');
    }

    public static function roleAllows(?string $role, string $ability): bool
    {
        $granted = config('permissions.roles.' . self::normaliseRole($role), []);

        return in_array('*', $granted, true) || in_array($ability, $granted, true);
    }

    /**
     * The ability a route's controller action needs, or null when no rule covers it.
     * First matching rule wins (config order).
     */
    public static function abilityForRoute(?Route $route, string $httpMethod): ?string
    {
        if (!$route) {
            return null;
        }

        $action = $route->getActionName(); // App\Http\Controllers\FeeController@storePayment
        if (!str_contains($action, '@')) {
            return null; // closures
        }
        [$class, $method] = explode('@', $action, 2);
        $short = class_basename($class) . '@' . $method;
        $verb = strtoupper($httpMethod === 'HEAD' ? 'GET' : $httpMethod);

        foreach (config('permissions.actions', []) as $ability => $patterns) {
            foreach ((array) $patterns as $pattern) {
                $verbs = null;
                if (str_contains($pattern, ' ')) {
                    [$verbList, $pattern] = explode(' ', $pattern, 2);
                    $verbs = explode('|', strtoupper($verbList));
                }
                if ($verbs !== null && !in_array($verb, $verbs, true)) {
                    continue;
                }
                if (Str::is($pattern, $short)) {
                    return $ability;
                }
            }
        }

        return null;
    }
}
