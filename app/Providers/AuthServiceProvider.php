<?php

namespace App\Providers;

use App\Support\ModuleAccess;
use App\Support\Modules;
use App\Support\Permissions;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // Role-based abilities from config/permissions.php (BUGFIX_PLAN Phase 4).
        foreach (Permissions::abilities() as $ability) {
            Gate::define($ability, fn ($user) => Permissions::roleAllows($user->role, $ability));
        }

        // Per-user module grants from config/modules.php + the *_module_permissions
        // tables. Used as Gate::allows('module.view', 'exams') and by the
        // @module / @moduleAction Blade directives.
        foreach (Modules::ACTIONS as $action) {
            Gate::define(
                'module.' . $action,
                fn ($user, string $module) => ModuleAccess::allows($user, $module, $action)
            );
        }

        // Only an unrestricted role may hand out module access.
        Gate::define('manage-teacher-access', fn ($user) => ModuleAccess::isUnrestricted($user));
    }
}
