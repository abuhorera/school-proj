<?php

namespace Tests\Feature;

use App\Models\FeePayment;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\BuildsCanteenFixtures;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Phase 4 (E1–E3): roles decide who can touch money.
 */
class PermissionsTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures, BuildsCanteenFixtures;

    private function feeSetup(): array
    {
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition Fee' => 10000]);

        return [$student, $this->allocate($student, $masters[0])];
    }

    private function pay($student, $alloc, int $amount = 1000)
    {
        return $this->post(route('fees.collect.store'), [
            'student_id' => $student->id,
            'fees' => [['item_id' => $alloc->id, 'amount' => $amount]],
        ]);
    }

    // ---------------------------------------------------------------- teacher

    public function test_teacher_has_no_finance_access()
    {
        [$student, $alloc] = $this->feeSetup();
        $this->actingAsRole('TEACHER');

        $this->get(route('fees.collect'))->assertForbidden();
        $this->get('/school/fees/collect')->assertForbidden(); // unnamed alias route too
        $this->pay($student, $alloc)->assertForbidden();
        $this->get(route('accounts.dashboard'))->assertForbidden();
        $this->get(route('canteen.pos'))->assertForbidden();
        $this->get(route('staff.payroll'))->assertForbidden();
        $this->post(route('staff.payroll.generate'))->assertForbidden();
        $this->get(route('courses.orders'))->assertForbidden();

        $this->assertDatabaseCount('fee_payments', 0);
    }

    public function test_teacher_keeps_non_finance_modules_and_sees_no_finance_menu()
    {
        $this->actingAsRole('TEACHER');

        // Sidebar sections and links (the dashboard body may still mention fees)
        $this->get(route('dashboard'))->assertOk()
            ->assertDontSee('id="menu-fees-parent"', false)
            ->assertDontSee('id="menu-accounts-parent"', false)
            ->assertDontSee('id="menu-canteen-parent"', false)
            ->assertDontSee('href="' . route('staff.payroll') . '"', false)
            ->assertSee('id="menu-students-parent"', false)
            ->assertSee('Teacher');
        $this->get(route('students.index'))->assertOk();
    }

    public function test_forbidden_json_request_gets_a_clear_message()
    {
        $this->actingAsRole('TEACHER');
        $p = $this->product();

        $this->posSale([$p->id => 1], ['cash' => 20])
            ->assertForbidden()
            ->assertJsonFragment(['message' => 'Your role (Teacher) does not allow this (canteen.pos). Ask a school admin if you need access.']);
    }

    // ---------------------------------------------------------------- cashier

    public function test_cashier_collects_but_cannot_give_money_back()
    {
        [$student, $alloc] = $this->feeSetup();
        $this->actingAsRole('CASHIER');

        $this->pay($student, $alloc)->assertRedirect()->assertSessionHasNoErrors();
        $payment = FeePayment::sole();

        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'duplicate'])->assertForbidden();
        $this->post(route('fees.apply-discount'), ['fee_discount_id' => 1, 'item_ids' => [$alloc->id]])->assertForbidden();
        $this->post(route('fees.waive-fine'), ['student_fee_item_id' => $alloc->id, 'amount' => 1, 'reason' => 'hardship'])->assertForbidden();
        $this->post(route('fees.groups.store'), ['name' => 'New'])->assertForbidden();

        $this->assertSame('active', $payment->fresh()->status);
    }

    public function test_cashier_collect_page_hides_revert_and_discount()
    {
        [$student, $alloc] = $this->feeSetup();
        $this->actingAsRole('CASHIER');
        $this->pay($student, $alloc);

        $this->get(route('fees.collect', ['admission_no' => $student->admission_no]))
            ->assertOk()
            ->assertSee('Pay selected')
            ->assertDontSee('data-action="' . route('fees.revert-payment', FeePayment::sole()->id) . '"', false)
            ->assertDontSee('onclick="event.stopPropagation(); openDiscountModal', false);
    }

    public function test_cashier_sells_at_the_canteen_but_cannot_void_or_refund()
    {
        $this->setUpCanteen();
        $this->actingAsRole('CASHIER');
        $p = $this->product(10, 20);

        $this->posSale([$p->id => 1], ['cash' => 20])->assertOk();
        $order = $this->lastOrder();

        $this->postJson(route('canteen.pos.void', $order->id), ['reason' => 'Mistake'])->assertForbidden();
        $this->post(route('canteen.refunds.store'), ['order_id' => $order->id, 'reason' => 'Cold food'])->assertForbidden();
        $this->post(route('canteen.wallets.adjust', $this->wallet(10)->id), ['direction' => 'credit', 'amount' => 5, 'reason' => 'Gift'])->assertForbidden();
        $this->get(route('canteen.pos'))->assertOk()->assertSee('var CAN_VOID = false', false);

        $this->assertSame('completed', $order->fresh()->status);
    }

    // ------------------------------------------------------------- accountant

    public function test_accountant_can_revert_discount_and_manage_accounts()
    {
        [$student, $alloc] = $this->feeSetup();
        $this->actingAsRole('ACCOUNTANT');

        $this->pay($student, $alloc);
        $this->post(route('fees.revert-payment', FeePayment::sole()->id), ['revert_reason' => 'duplicate'])->assertSessionHasNoErrors();
        $this->get(route('accounts.dashboard'))->assertOk();
        $this->get(route('staff.payroll'))->assertOk();

        $this->assertSame('voided', FeePayment::withVoided()->sole()->status);
    }

    public function test_admin_can_do_everything()
    {
        $this->setUpCanteen();
        $this->actingAsRole('SCHOOL_ADMIN');

        $this->get(route('fees.collect'))->assertOk();
        $this->get(route('canteen.pos'))->assertOk()->assertSee('var CAN_VOID = true', false);
        $this->get(route('staff.payroll'))->assertOk();
    }

    // ------------------------------------------------------------ edge cases

    public function test_unknown_or_empty_role_gets_no_finance_access()
    {
        $user = User::factory()->create(['role' => 'JANITOR']);
        $this->actingAs($user);

        $this->get(route('fees.collect'))->assertForbidden();
        $this->assertSame('TEACHER', $user->role_key);
    }

    public function test_role_names_are_matched_loosely()
    {
        $this->assertSame('SCHOOL_ADMIN', Permissions::normaliseRole('school admin'));
        $this->assertSame('ACCOUNTANT', Permissions::normaliseRole('accountant'));
    }

    public function test_new_users_default_to_the_least_privileged_role()
    {
        $user = User::create(['name' => 'New', 'email' => 'new@test.local', 'password' => bcrypt('x')]);

        $this->assertSame('TEACHER', $user->fresh()->role);
    }

    // --------------------------------------------------------------- logout

    public function test_logout_is_post_only()
    {
        $this->actingAsRole('TEACHER');

        $this->get('/logout')->assertStatus(405);
        $this->assertAuthenticated();

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // ------------------------------------------------------ config sanity

    /** Every rule naming a concrete method must point at a real controller method. */
    public function test_permission_rules_point_at_real_methods()
    {
        foreach (config('permissions.actions') as $ability => $patterns) {
            foreach ($patterns as $pattern) {
                $pattern = str_contains($pattern, ' ') ? explode(' ', $pattern, 2)[1] : $pattern;
                [$controller, $method] = explode('@', $pattern);
                $class = "App\\Http\\Controllers\\{$controller}";
                $this->assertTrue(class_exists($class), "{$ability}: {$controller} does not exist");
                if (!str_contains($method, '*')) {
                    $this->assertTrue(method_exists($class, $method), "{$ability}: {$pattern} does not exist");
                }
            }
        }
    }

    /** No fee, accounts or canteen route may be left uncovered. */
    public function test_every_finance_route_needs_an_ability()
    {
        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();
            if (!preg_match('/\\\\(FeeController|AccountsController|CanteenController)@/', $action)) {
                continue;
            }
            foreach ($route->methods() as $verb) {
                $this->assertNotNull(
                    Permissions::abilityForRoute($route, $verb),
                    "{$verb} {$route->uri()} ({$action}) has no permission rule"
                );
            }
        }
    }
}
