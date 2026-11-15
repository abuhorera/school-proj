<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_school_pages()
    {
        $this->get('/school/dashboard')->assertRedirect('/login');
        $this->get('/school/collect-fees')->assertRedirect('/login');
    }

    public function test_guest_cannot_post_payments()
    {
        $this->post('/school/collect-fees/store', ['student_id' => 1, 'amount_paid' => 100])
            ->assertRedirect('/login');

        $this->assertDatabaseCount('fee_payments', 0);
    }

    public function test_demo_login_is_disabled_outside_local()
    {
        config(['app.demo_login' => false]);

        $this->get('/demo-login/schooladmin')->assertNotFound();
        $this->assertGuest();
    }

    public function test_demo_login_rejects_unknown_role_when_enabled()
    {
        config(['app.demo_login' => true]);
        User::factory()->create();

        $this->get('/demo-login/not-a-role')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_can_log_in_with_password()
    {
        $user = User::factory()->create(['email' => 'cashier@test.local']);

        $this->post('/login', ['email' => 'cashier@test.local', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected()
    {
        User::factory()->create(['email' => 'cashier@test.local']);

        $this->post('/login', ['email' => 'cashier@test.local', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
