<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Dead route wiring is invisible at rest: a route naming a controller method that does
 * not exist, or a view calling route() with a name nobody registered, only shows up when
 * someone opens that page — often the empty-state branch, which is a new school.
 */
class RoutesResolveTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSchool();
        $this->actingAsAdmin();
    }

    /** Every registered route must point at a controller method that exists. */
    public function test_every_route_resolves_to_a_real_controller_method()
    {
        $broken = [];

        foreach (Route::getRoutes() as $route) {
            $action = $route->getAction('controller');
            if (!is_string($action) || !str_contains($action, '@')) {
                continue;
            }
            [$class, $method] = explode('@', $action, 2);
            if (!str_starts_with($class, 'App\\Http\\Controllers')) {
                continue;
            }
            if (!class_exists($class) || !method_exists($class, $method)) {
                $broken[] = ($route->getName() ?? '-') . ' [' . $route->uri() . '] -> ' . $action;
            }
        }

        $this->assertSame([], $broken, "routes pointing at methods that do not exist:\n" . implode("\n", $broken));
    }

    /** Every route name used in a Blade view must be registered. */
    public function test_every_route_name_used_in_a_view_is_registered()
    {
        $names = [];
        $dir = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($dir as $file) {
            if (!$file->isFile() || !str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            // `request()->route('page')` reads a parameter, it does not name a route.
            $src = preg_replace('/->\s*route\(/', '->PARAM(', file_get_contents($file->getPathname()));
            if (preg_match_all('/route\(\s*[\'"]([A-Za-z0-9_.\-]+)[\'"]/', $src, $m)) {
                foreach ($m[1] as $n) {
                    $names[$n][] = str_replace(resource_path('views') . DIRECTORY_SEPARATOR, '', $file->getPathname());
                }
            }
        }

        // Laravel's unused starter page, which guards its own link with Route::has().
        unset($names['register']);

        $missing = [];
        foreach ($names as $name => $files) {
            if (!Route::has($name)) {
                $missing[] = $name . ' (' . implode(', ', array_unique($files)) . ')';
            }
        }

        $this->assertSame([], $missing, "views call route() with names that are not registered:\n" . implode("\n", $missing));
    }

    /** The URLs and links that used to break must now work. */
    public function test_the_repaired_screens_open()
    {
        foreach (['/school/osm', '/school/surveys'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }

        // Both management cards threw on an empty database because of the bad link:
        // the empty state is the branch that renders it, so an empty database is the
        // case that has to pass here.
        $this->assertSame(0, \App\Models\BiometricDevice::count());
        $this->assertSame(0, \App\Models\CbcCompetency::count());

        $this->get(route('management.devices'))->assertStatus(200);
        $this->get(route('management.hpc-cbc'))->assertStatus(200);
    }
}
