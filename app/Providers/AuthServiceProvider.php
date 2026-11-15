<?php

namespace App\Providers;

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
    }
}
