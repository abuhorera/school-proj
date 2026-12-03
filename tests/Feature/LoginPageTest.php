<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * The /login page: what it shows a guest, what it must not show, and the one
 * authentication path it is allowed to use.
 */
class LoginPageTest extends TestCase
{
    use RefreshDatabase;
    use BuildsFeeFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('');
    }

    private function makeTeacher(string $password = 'teacher-pass'): User
    {
        return User::factory()->create([
            'email' => 'teacher.login@test.local',
            'role' => 'TEACHER',
            'password' => Hash::make($password),
        ]);
    }

    public function test_page_renders_for_a_guest()
    {
        $school = $this->makeSchool();

        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Sign In', false);
        // The school's name comes from the record, not from a literal.
        $response->assertSee($school->name, false);
        // Both forms post to the one login route.
        $response->assertSee('action="' . route('login') . '"', false);
    }

    public function test_page_shows_no_invented_school_name_or_statistics()
    {
        $this->makeSchool();

        $response = $this->get('/login');

        $response->assertDontSee('YUG INTERNATIONAL SCHOOL', false);
        $response->assertDontSee('Sunita Sharma', false);
        $response->assertDontSee('Most explored', false);
        $response->assertDontSee('v3.8.0', false);
    }

    public function test_page_does_not_prefill_any_credentials()
    {
        $this->get('/login')
            ->assertDontSee('admin@yugschool.com', false)
            ->assertDontSee('value="password"', false);
    }

    public function test_platform_owner_entry_point_is_hidden()
    {
        $response = $this->get('/login');

        // No link to a passwordless owner sign-in anywhere on the page.
        $response->assertDontSee(route('demo.login', 'superadmin'), false);
        $response->assertDontSee('Superadmin', false);

        // The owner block that remains in the markup is display:none.
        $response->assertSee('owner-entry', false);
        $response->assertSee('.owner-entry { display: none !important; }', false);
        $response->assertSee('style="display:none" aria-hidden="true" hidden', false);
    }

    public function test_role_tiles_do_not_link_to_a_passwordless_login()
    {
        $response = $this->get('/login');

        foreach (['schooladmin', 'teacher', 'accountant', 'admin'] as $role) {
            $response->assertDontSee(route('demo.login', $role), false);
        }

        // The teacher tile opens the dialog instead of navigating.
        $response->assertSee('aria-controls="teacher-login-dialog"', false);
        $response->assertSee('id="teacher-login-dialog"', false);
    }

    public function test_teacher_panel_posts_to_the_shared_login_route_with_csrf()
    {
        $response = $this->get('/login');

        $response->assertSee('name="panel" value="teacher"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSee('id="teacher-remember"', false);
        $response->assertSee('for="teacher-email"', false);
        $response->assertSee('for="teacher-password"', false);
    }

    public function test_no_route_logs_a_user_in_without_a_password()
    {
        $this->makeTeacher();

        // Demo login is off unless DEMO_LOGIN is set explicitly.
        $this->assertFalse(config('app.demo_login'));

        foreach (['schooladmin', 'admin', 'teacher', 'accountant', 'superadmin'] as $role) {
            $this->get('/demo-login/' . $role)->assertNotFound();
            $this->assertGuest();
        }
    }

    public function test_demo_login_never_hands_out_a_platform_owner_session()
    {
        config(['app.demo_login' => true]);

        User::factory()->create([
            'email' => 'superadmin@multischoolerp.com',
            'role' => 'SUPERADMIN',
        ]);

        $this->get('/demo-login/superadmin')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_demo_login_cannot_be_used_to_switch_roles_mid_session()
    {
        config(['app.demo_login' => true]);

        $teacher = User::factory()->create([
            'email' => 'teacher@yugschool.com',
            'role' => 'TEACHER',
        ]);
        $admin = User::factory()->create([
            'email' => 'admin@yugschool.com',
            'role' => 'SCHOOL_ADMIN',
        ]);

        $this->actingAs($teacher);

        // `guest` middleware sends an authenticated visitor to the dashboard.
        $this->get('/demo-login/schooladmin')->assertRedirect();
        $this->assertAuthenticatedAs($teacher);
    }

    public function test_teacher_panel_rejects_bad_credentials_and_reopens_with_errors()
    {
        $this->makeTeacher();

        $response = $this->from('/login')->post('/login', [
            'panel' => 'teacher',
            'email' => 'teacher.login@test.local',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        // The panel marker survives, so the dialog renders open with the errors.
        $this->assertSame('teacher', session('_old_input.panel'));
        $this->followRedirects($response)
            ->assertSee('aria-expanded="true"', false)
            ->assertSee('do not match our records', false);
    }

    public function test_teacher_panel_validates_a_missing_password()
    {
        $response = $this->from('/login')->post('/login', [
            'panel' => 'teacher',
            'email' => 'teacher.login@test.local',
            'password' => '',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_teacher_panel_signs_in_a_real_teacher()
    {
        $teacher = $this->makeTeacher('teacher-pass');

        $response = $this->post('/login', [
            'panel' => 'teacher',
            'email' => 'teacher.login@test.local',
            'password' => 'teacher-pass',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($teacher);
    }

    public function test_a_suspended_teacher_cannot_sign_in()
    {
        $teacher = $this->makeTeacher('teacher-pass');
        $teacher->forceFill(['is_active' => false])->save();

        $this->post('/login', [
            'panel' => 'teacher',
            'email' => 'teacher.login@test.local',
            'password' => 'teacher-pass',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_throttled()
    {
        $this->makeTeacher();

        $last = null;
        for ($i = 0; $i < 11; $i++) {
            $last = $this->post('/login', [
                'panel' => 'teacher',
                'email' => 'teacher.login@test.local',
                'password' => 'wrong-password',
            ]);
        }

        $this->assertSame(429, $last->getStatusCode());
        $this->assertGuest();
    }
}
