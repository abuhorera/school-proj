<?php

namespace Tests\Feature\Phase6;

use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\CanteenProduct;
use App\Models\CanteenWallet;
use App\Models\FeeMaster;
use App\Models\FeePayment;
use App\Models\StudentFeeAllocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuildsCanteenFixtures;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Phase 6: audit log, current academic session, explicit fillable fields.
 */
class HardeningTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures, BuildsCanteenFixtures;

    // ---------------------------------------------------------------- audit

    public function test_payment_and_void_are_audited_with_user_and_changes()
    {
        $admin = $this->actingAsAdmin();
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition Fee' => 10000]);
        $alloc = $this->allocate($student, $masters[0]);

        $this->post(route('fees.collect.store'), ['student_id' => $student->id, 'fees' => [['item_id' => $alloc->id, 'amount' => 4000]]]);
        $payment = FeePayment::sole();
        $this->post(route('fees.revert-payment', $payment->id), ['revert_reason' => 'duplicate']);

        $created = AuditLog::where('auditable_type', FeePayment::class)->where('event', 'created')->sole();
        $this->assertEquals($admin->id, $created->user_id);
        $this->assertEquals(4000, $created->new_values['amount_paid']);
        $this->assertSame('POST school/collect-fees/store', $created->url);

        $voided = AuditLog::where('auditable_type', FeePayment::class)->where('event', 'updated')->sole();
        $this->assertSame('active', $voided->old_values['status']);
        $this->assertSame('voided', $voided->new_values['status']);

        $allocChanges = AuditLog::where('auditable_type', StudentFeeAllocation::class)->where('auditable_id', $alloc->id)->where('event', 'updated')->get();
        $this->assertSame(['0', '4000'], [(string) (float) $allocChanges[0]->old_values['paid_amount'], (string) (float) $allocChanges[0]->new_values['paid_amount']]);
    }

    public function test_rejected_operations_leave_no_audit_trail()
    {
        $this->actingAsAdmin();
        $this->setUpCanteen();
        $p = $this->product(10, 20);
        $w = $this->wallet(0);
        AuditLog::query()->delete();

        $this->posSale([$p->id => 3], ['wallet' => 60], $w)->assertStatus(422);

        $this->assertSame(0, AuditLog::count());
    }

    public function test_secrets_are_never_written_to_the_log()
    {
        $this->actingAsAdmin();
        $this->setUpCanteen();
        $w = $this->wallet(10);

        $this->post(route('canteen.wallets.pin', $w->id), ['pin' => '2468', 'pin_mode' => 'always']);

        $log = AuditLog::where('auditable_type', CanteenWallet::class)->where('event', 'updated')->latest('id')->first();
        $this->assertArrayHasKey('pin_mode', $log->new_values);
        $this->assertArrayNotHasKey('pin', $log->new_values);
        $this->assertStringNotContainsString('2468', json_encode(AuditLog::all()));
        $this->assertTrue(Hash::check('2468', $w->fresh()->pin));
    }

    public function test_role_changes_are_audited()
    {
        $admin = $this->actingAsAdmin();
        $user = \App\Models\User::factory()->create(['role' => 'TEACHER']);

        $user->role = 'ACCOUNTANT';
        $user->save();

        $log = AuditLog::where('auditable_type', \App\Models\User::class)->where('auditable_id', $user->id)->where('event', 'updated')->sole();
        $this->assertSame(['TEACHER', 'ACCOUNTANT'], [$log->old_values['role'], $log->new_values['role']]);
        $this->assertEquals($admin->id, $log->user_id);
    }

    public function test_audit_log_page_is_for_admins_only()
    {
        $this->actingAsAdmin();
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition Fee' => 10000]);
        $alloc = $this->allocate($student, $masters[0]);
        $this->post(route('fees.collect.store'), ['student_id' => $student->id, 'fees' => [['item_id' => $alloc->id, 'amount' => 100]]]);

        $this->get(route('audit.index'))->assertOk()->assertSee('Fee payment')->assertSee('amount_paid');
        $this->get(route('audit.index', ['type' => FeePayment::class, 'event' => 'created']))->assertOk()->assertSee('Fee payment');
        $this->get(route('dashboard'))->assertSee(route('audit.index'), false);

        $this->actingAsRole('ACCOUNTANT');
        $this->get(route('audit.index'))->assertForbidden();
        $this->get(route('dashboard'))->assertDontSee(route('audit.index'), false);
    }

    // --------------------------------------------------------------- session

    public function test_new_fee_heads_use_the_current_session_not_id_1()
    {
        $this->actingAsAdmin();
        $school = $this->makeSchool();
        $old = AcademicSession::create(['school_id' => $school->id, 'name' => '2025-26', 'is_current' => false]);
        $current = AcademicSession::create(['school_id' => $school->id, 'name' => '2026-27', 'is_current' => true]);

        $this->post(route('fees.groups.store'), ['name' => 'Term 2', 'fees' => [['fee_type_name' => 'Tuition', 'amount' => 5000, 'due_date' => now()->addMonth()->toDateString()]]]);

        $this->assertEquals($current->id, FeeMaster::sole()->session_id);
        $this->assertNotEquals($old->id, $current->id);
    }

    // -------------------------------------------------------------- fillable

    public function test_request_data_cannot_set_unlisted_columns()
    {
        $this->actingAsAdmin();
        $this->setUpCanteen();
        $p = $this->product(10, 20);
        $originalId = $p->id;

        $this->post(route('canteen.products.update', $p->id), ['name' => 'Renamed', 'id' => 999, 'created_at' => '2000-01-01']);

        $this->assertNull(CanteenProduct::find(999));
        $fresh = CanteenProduct::find($originalId);
        $this->assertSame('Renamed', $fresh->name);
        $this->assertNotSame('2000-01-01', $fresh->created_at->toDateString());
    }

    public function test_money_models_have_explicit_fillable_lists()
    {
        foreach ([
            \App\Models\FeePayment::class, \App\Models\StudentFeeAllocation::class, \App\Models\CanteenWallet::class,
            \App\Models\CanteenOrder::class, \App\Models\BankAccount::class, \App\Models\Income::class,
            \App\Models\Expense::class, \App\Models\CourseOrder::class, \App\Models\CanteenProduct::class,
        ] as $class) {
            $m = new $class();
            $this->assertNotEmpty($m->getFillable(), "{$class} has no \$fillable");
            $this->assertNotContains('id', $m->getFillable(), "{$class} lets id be mass-assigned");
        }
    }
}
