<?php

namespace App\Support;

use App\Models\RoleModulePermission;
use App\Models\User;
use App\Models\UserModulePermission;
use Illuminate\Support\Facades\Schema;

/**
 * Who may open which module.
 *
 * Resolution order for a user:
 *   1. An unrestricted role (super admin, school admin) gets everything.
 *   2. A role that is not managed (accountant, cashier) is not module-gated at
 *      all — config/permissions.php already decides what they may do.
 *   3. A managed user on 'custom' access uses their own grants; a module with
 *      no row is closed.
 *   4. A managed user on 'inherit' uses the role template; when the template
 *      is empty, the 'teacher_default' flags in config/modules.php apply, so
 *      an untouched install behaves exactly as before.
 *
 * Matrices are memoised per user for the life of the request, so a page with
 * forty sidebar checks hits the database once.
 */
class ModuleAccess
{
    /** @var array<int, array> user id → matrix */
    private static array $cache = [];

    /** @var array<string, array> role → matrix */
    private static array $roleCache = [];

    /** Drop the memoised matrices (after saving grants, and between tests). */
    public static function flush(?int $userId = null): void
    {
        if ($userId === null) {
            self::$cache = [];
            self::$roleCache = [];

            return;
        }

        unset(self::$cache[$userId]);
    }

    public static function isUnrestricted(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return in_array(
            Permissions::normaliseRole($user->role),
            config('modules.unrestricted_roles', []),
            true
        );
    }

    /** True when this user's access is decided by module grants at all. */
    public static function isManaged(?User $user): bool
    {
        if (!$user || self::isUnrestricted($user)) {
            return false;
        }

        return in_array(
            Permissions::normaliseRole($user->role),
            config('modules.managed_roles', []),
            true
        );
    }

    /**
     * The user's effective matrix: module key → ['view' => bool, ...].
     * Unrestricted and unmanaged users get a full matrix, so every caller can
     * treat this as the single source of truth.
     */
    public static function matrixFor(?User $user): array
    {
        if (!$user) {
            return Modules::emptyMatrix();
        }

        if (!self::isManaged($user)) {
            return Modules::fullMatrix();
        }

        if (isset(self::$cache[$user->id])) {
            return self::$cache[$user->id];
        }

        return self::$cache[$user->id] = self::resolve($user);
    }

    private static function resolve(User $user): array
    {
        if (!self::tablesReady()) {
            return Modules::defaultMatrix();
        }

        if ($user->module_access_mode === 'custom') {
            return self::fromRows(
                UserModulePermission::where('user_id', $user->id)->get()
            );
        }

        return self::roleMatrix(Permissions::normaliseRole($user->role));
    }

    /** The role template, falling back to the config defaults when unset. */
    public static function roleMatrix(string $role): array
    {
        if (isset(self::$roleCache[$role])) {
            return self::$roleCache[$role];
        }

        if (!self::tablesReady()) {
            return self::$roleCache[$role] = Modules::defaultMatrix();
        }

        $rows = RoleModulePermission::where('role', $role)->get();

        return self::$roleCache[$role] = $rows->isEmpty()
            ? Modules::defaultMatrix()
            : self::fromRows($rows);
    }

    /** True when the role template has been configured (rather than defaulted). */
    public static function roleTemplateIsConfigured(string $role): bool
    {
        return self::tablesReady() && RoleModulePermission::where('role', $role)->exists();
    }

    /** @param \Illuminate\Support\Collection $rows */
    private static function fromRows($rows): array
    {
        $matrix = Modules::emptyMatrix();

        foreach ($rows as $row) {
            if (!Modules::exists($row->module)) {
                continue; // a module that was removed from the registry
            }
            foreach (Modules::ACTIONS as $action) {
                $matrix[$row->module][$action] =
                    (bool) $row->{'can_' . $action} && Modules::supports($row->module, $action);
            }
        }

        return $matrix;
    }

    /** May this user perform $action in $module? */
    public static function allows(?User $user, string $module, string $action = 'view'): bool
    {
        if (!$user) {
            return false;
        }

        if (!Modules::exists($module)) {
            return true; // not a gated module: other rules decide
        }

        if (!self::isManaged($user)) {
            return true;
        }

        $matrix = self::matrixFor($user);

        // Any write implies the module is visible; view is the floor.
        if ($action !== 'view' && !($matrix[$module]['view'] ?? false)) {
            return false;
        }

        return (bool) ($matrix[$module][$action] ?? false);
    }

    /** Module keys the user can see, in registry order. */
    public static function visibleModules(?User $user): array
    {
        $matrix = self::matrixFor($user);

        return array_values(array_filter(
            Modules::keys(),
            fn ($key) => (bool) ($matrix[$key]['view'] ?? false)
        ));
    }

    /**
     * Replace a user's grants with $matrix and switch them to custom access.
     * Rows that grant nothing are deleted rather than stored, so the table
     * stays readable.
     */
    public static function saveUserMatrix(User $user, array $matrix, ?int $grantedBy = null): void
    {
        foreach (Modules::keys() as $module) {
            $flags = [];
            foreach (Modules::ACTIONS as $action) {
                $flags['can_' . $action] =
                    (bool) ($matrix[$module][$action] ?? false) && Modules::supports($module, $action);
            }

            // "view" is the floor: a write grant without it would be unreachable.
            if (in_array(true, $flags, true)) {
                $flags['can_view'] = true;
            }

            $existing = UserModulePermission::where('user_id', $user->id)
                ->where('module', $module)
                ->first();

            if (!in_array(true, $flags, true)) {
                $existing?->delete();

                continue;
            }

            if ($existing) {
                $existing->update($flags + ['granted_by' => $grantedBy]);
            } else {
                UserModulePermission::create(
                    $flags + ['user_id' => $user->id, 'module' => $module, 'granted_by' => $grantedBy]
                );
            }
        }

        $user->forceFill([
            'module_access_mode' => 'custom',
            'module_access_updated_at' => now(),
        ])->save();

        self::flush($user->id);
    }

    /** Drop a user's own grants so they follow the role template again. */
    public static function resetUserToRole(User $user): void
    {
        UserModulePermission::where('user_id', $user->id)->delete();

        $user->forceFill([
            'module_access_mode' => 'inherit',
            'module_access_updated_at' => now(),
        ])->save();

        self::flush($user->id);
    }

    /** Replace the template for a role. */
    public static function saveRoleMatrix(string $role, array $matrix): void
    {
        foreach (Modules::keys() as $module) {
            $flags = [];
            foreach (Modules::ACTIONS as $action) {
                $flags['can_' . $action] =
                    (bool) ($matrix[$module][$action] ?? false) && Modules::supports($module, $action);
            }
            if (in_array(true, $flags, true)) {
                $flags['can_view'] = true;
            }

            RoleModulePermission::updateOrCreate(
                ['role' => $role, 'module' => $module],
                $flags
            );
        }

        self::flush();
    }

    /**
     * Guard for installs where the migration has not run yet (the sidebar is
     * rendered on the very first request after a deploy).
     */
    private static function tablesReady(): bool
    {
        static $ready = false;

        // Only the positive answer is remembered: once the migration has run
        // the schema will not go away, but a "not yet" must be re-checked.
        if (!$ready) {
            $ready = Schema::hasTable('user_module_permissions')
                && Schema::hasTable('role_module_permissions')
                && Schema::hasColumn('users', 'module_access_mode');
        }

        return $ready;
    }
}
