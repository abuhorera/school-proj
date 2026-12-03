<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Public website content ($site('school.phone'), $site->title(...)) for the site and its admin editor.
        \Illuminate\Support\Facades\View::composer(['site.*', 'website.*'], function ($view) {
            $view->with('site', new \App\Support\SiteContent());
        });

        $this->registerModuleDirectives();

        // Sidebar section counts: how many modules this user can actually open,
        // so the headers do not promise "MANAGEMENT (21)" to a teacher who has
        // been granted four of them.
        \Illuminate\Support\Facades\View::composer('layouts.app', function ($view) {
            $visible = \App\Support\ModuleAccess::visibleModules(auth()->user());
            $registry = \App\Support\Modules::all();

            $perGroup = [];
            foreach ($visible as $key) {
                $group = $registry[$key]['group'] ?? 'modules';
                $perGroup[$group] = ($perGroup[$group] ?? 0) + 1;
            }

            $view->with([
                'grantedModuleCount' => count($visible),
                'grantedModuleCounts' => $perGroup,
            ]);
        });
    }

    /**
     * Blade directives for module access, used to hide sidebar entries and
     * shortcuts a teacher has not been granted:
     *
     *   @module('exams') … @endmodule                 — can they see it?
     *   @moduleAction('exams', 'create') … @endmoduleAction — may they add?
     *
     * Both are true for admins and for roles that are not module-managed, so
     * wrapping an existing menu entry never takes it away from staff.
     */
    private function registerModuleDirectives(): void
    {
        \Illuminate\Support\Facades\Blade::if('module', function (...$modules) {
            $user = auth()->user();

            foreach ($modules as $module) {
                if (\App\Support\ModuleAccess::allows($user, $module, 'view')) {
                    return true;
                }
            }

            return false;
        });

        \Illuminate\Support\Facades\Blade::if('moduleAction', function (string $module, string $action = 'view') {
            return \App\Support\ModuleAccess::allows(auth()->user(), $module, $action);
        });
    }
}
