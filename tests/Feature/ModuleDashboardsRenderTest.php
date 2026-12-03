<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Every module dashboard must render on an empty database, and none of them may show a
 * figure that is not in it.
 *
 * The module dashboards carried the same pattern as the main one: plausible-looking
 * literals that only surfaced when a query came back empty — which is exactly the state a
 * new school starts in. `CourseController` showed 40 enrolments and 26 certificates from
 * `?: 40` and `?: 26`; the Accounts chart was two literal arrays under a comment reading
 * "Simulated Responsive Bars"; Assessments defaulted its average score to 74.4%.
 */
class ModuleDashboardsRenderTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSchool();
        $this->actingAsAdmin();
    }

    /** Route name => figures that must never appear, because nothing in the database says them. */
    public static function dashboards(): array
    {
        return [
            'accounts' => ['accounts.dashboard', ['8,92,000', '5,41,000', '3,51,000', '45,000.00']],
            'students' => ['students.dashboard', ['Active Academic Session 2026-27', '100% Assigned']],
            'fees' => ['fees.dashboard', ['Session 2026-27', 'November 2026']],
            'courses' => ['courses.dashboard', ['26% of all enrolments completed']],
            'osm' => ['osm.dashboard', ['5.8', '68%']],
            'alumni' => ['alumni.dashboard', ['Batch of 2026']],
            'assessments' => ['assessment.dashboard', ['74.4']],
            'surveys' => ['survey.dashboard', ['86%']],
            'academics' => ['academics.dashboard', []],
            'exams' => ['exams.dashboard', []],
            'front office' => ['front-office.dashboard', []],
            'leads' => ['leads.dashboard', []],
            'inventory' => ['school.inventory.dashboard', []],
            'transport' => ['school.transport.dashboard', []],
            'hostel' => ['school.hostel.dashboard', []],
            'canteen' => ['canteen.dashboard', []],
            'assets' => ['school.assets.dashboard', []],
            'ptm' => ['ptm.dashboard', []],
            'cbc' => ['cbc.dashboard', []],
            'hpc' => ['hpc.dashboard', []],
            'online exams' => ['online-exams.dashboard', []],
            'lesson plans' => ['lesson-plans.dashboard', []],
        ];
    }

    /**
     * @dataProvider dashboards
     */
    public function test_a_module_dashboard_renders_and_invents_nothing(string $route, array $forbidden)
    {
        if (!\Illuminate\Support\Facades\Route::has($route)) {
            $this->markTestSkipped("route {$route} is not registered");
        }

        $response = $this->get(route($route));

        $this->assertLessThan(
            500,
            $response->getStatusCode(),
            "{$route} failed to render (likely a variable the controller no longer passes)"
        );

        if ($response->getStatusCode() !== 200) {
            $this->markTestSkipped("{$route} returned {$response->getStatusCode()}, not a render");
        }

        $html = $response->getContent();
        foreach ($forbidden as $ghost) {
            $this->assertStringNotContainsString(
                $ghost,
                $html,
                "{$route} still shows the hard-coded value \"{$ghost}\" on an empty database"
            );
        }
    }
}
