<?php

namespace Tests\Feature\Fees;

use App\Models\FeeConcessionRequest;
use App\Models\FeeDiscount;
use App\Models\FeeFineRule;
use App\Models\FeeHead;
use App\Models\Guardian;
use App\Models\StudentFeeAllocation;
use App\Services\Fees\LateFineCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/** FEES_UPGRADE_PLAN U2 — concessions with approval, scoped discounts and fine rules. */
class ConcessionControlTest extends TestCase
{
    use RefreshDatabase;
    use BuildsFeeFixtures;

    private $student;
    private StudentFeeAllocation $tuition;
    private StudentFeeAllocation $transport;
    private FeeHead $tuitionHead;
    private FeeHead $transportHead;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition Fee' => 10000, 'Transport Fee' => 2000]);
        $this->tuitionHead = FeeHead::findOrCreateByName('Tuition Fee');
        $this->transportHead = FeeHead::findOrCreateByName('Transport Fee');
        $masters[0]->feeType->update(['fee_head_id' => $this->tuitionHead->id]);
        $masters[1]->feeType->update(['fee_head_id' => $this->transportHead->id]);
        $this->tuition = $this->allocate($this->student, $masters[0]);
        $this->transport = $this->allocate($this->student, $masters[1]);
    }

    private function discount(array $attrs = []): FeeDiscount
    {
        static $n = 0;
        $n++;

        return FeeDiscount::create(array_merge([
            'name' => "Disc {$n}", 'code' => "D{$n}", 'type' => 'percentage', 'amount' => 10, 'is_active' => true,
        ], $attrs));
    }

    private function give(FeeDiscount $d, array $ids, ?string $reason = null)
    {
        return $this->post(route('fees.apply-discount'), array_filter(['fee_discount_id' => $d->id, 'item_ids' => $ids, 'reason' => $reason]));
    }

    // -------------------------------------------------------- concessions

    public function test_discount_without_approval_is_applied_and_registered()
    {
        $user = $this->actingAsRole('ACCOUNTANT');
        $this->give($this->discount(), [$this->tuition->id])->assertSessionHasNoErrors();

        $this->assertEquals(1000, (float) $this->tuition->fresh()->discount_amount);
        $row = FeeConcessionRequest::sole();
        $this->assertSame('approved', $row->status);
        $this->assertEquals(1000, (float) $row->amount);
        $this->assertEquals($user->id, $row->requested_by);
    }

    public function test_discount_needing_approval_waits_for_an_approver()
    {
        $this->actingAsRole('ACCOUNTANT');
        $d = $this->discount(['needs_approval' => true, 'amount' => 100]);

        $this->give($d, [$this->tuition->id])->assertSessionHasErrors('reason');
        $this->give($d, [$this->tuition->id], 'Staff ward, letter on file')->assertSessionHasNoErrors();

        $this->assertEquals(0, (float) $this->tuition->fresh()->discount_amount);
        $req = FeeConcessionRequest::sole();
        $this->assertSame('pending', $req->status);
        $this->assertEquals(10000, (float) $req->amount);

        // asking twice for the same thing is refused
        $this->give($d, [$this->tuition->id], 'Again')->assertSessionHasErrors('fee_discount_id');

        // an approver accepts it
        $admin = $this->actingAsAdmin();
        $this->post(route('fees.concessions.approve', $req->id))->assertSessionHasNoErrors();
        $this->assertEquals(10000, (float) $this->tuition->fresh()->discount_amount);
        $this->assertSame('approved', $req->fresh()->status);
        $this->assertEquals($admin->id, $req->fresh()->decided_by);
    }

    public function test_approver_cannot_approve_own_request()
    {
        $admin = $this->actingAsAdmin();
        $d = $this->discount(['needs_approval' => true]);
        $req = FeeConcessionRequest::create([
            'student_id' => $this->student->id, 'fee_discount_id' => $d->id, 'allocation_ids' => [$this->tuition->id],
            'amount' => 1000, 'reason' => 'x', 'status' => 'pending', 'requested_by' => $admin->id,
        ]);

        $this->post(route('fees.concessions.approve', $req->id))->assertSessionHasErrors('request');
        $this->assertSame('pending', $req->fresh()->status);
        $this->assertEquals(0, (float) $this->tuition->fresh()->discount_amount);
    }

    public function test_approver_applies_a_needs_approval_discount_directly()
    {
        $this->actingAsAdmin();
        $this->give($this->discount(['needs_approval' => true]), [$this->tuition->id])->assertSessionHasNoErrors();

        $this->assertEquals(1000, (float) $this->tuition->fresh()->discount_amount);
        $this->assertSame('approved', FeeConcessionRequest::sole()->status);
    }

    public function test_reject_needs_a_reason_and_changes_nothing()
    {
        $this->actingAsRole('ACCOUNTANT');
        $this->give($this->discount(['needs_approval' => true]), [$this->tuition->id], 'Merit')->assertSessionHasNoErrors();
        $req = FeeConcessionRequest::sole();

        $this->actingAsAdmin();
        $this->post(route('fees.concessions.reject', $req->id))->assertSessionHasErrors('decision_note');
        $this->post(route('fees.concessions.reject', $req->id), ['decision_note' => 'No proof'])->assertSessionHasNoErrors();

        $this->assertSame('rejected', $req->fresh()->status);
        $this->assertEquals(0, (float) $this->tuition->fresh()->discount_amount);
        // a decided request cannot be approved afterwards
        $this->post(route('fees.concessions.approve', $req->id))->assertSessionHasErrors('request');
    }

    public function test_cashier_and_accountant_cannot_approve()
    {
        $this->actingAsRole('ACCOUNTANT');
        $this->give($this->discount(['needs_approval' => true]), [$this->tuition->id], 'Merit');
        $req = FeeConcessionRequest::sole();

        $this->post(route('fees.concessions.approve', $req->id))->assertForbidden();
        $this->actingAsRole('CASHIER');
        $this->post(route('fees.concessions.approve', $req->id))->assertForbidden();
        $this->post(route('fees.apply-discount'), ['fee_discount_id' => $req->fee_discount_id, 'item_ids' => [$this->tuition->id]])->assertForbidden();
        $this->assertSame('pending', $req->fresh()->status);
    }

    public function test_request_that_could_never_apply_is_refused_up_front()
    {
        $this->tuition->update(['paid_amount' => 5000, 'status' => 'partial']);
        $this->actingAsRole('ACCOUNTANT');

        $this->give($this->discount(['needs_approval' => true, 'amount' => 100]), [$this->tuition->id], 'Staff ward')
            ->assertSessionHasErrors('fee_discount_id');
        $this->assertSame(0, FeeConcessionRequest::count());
    }

    public function test_requester_can_withdraw()
    {
        $this->actingAsRole('ACCOUNTANT');
        $this->give($this->discount(['needs_approval' => true]), [$this->tuition->id], 'Merit');
        $req = FeeConcessionRequest::sole();

        $this->post(route('fees.concessions.cancel', $req->id))->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $req->fresh()->status);
    }

    public function test_concession_above_the_limit_needs_approval()
    {
        config(['fees.concession_approval_above' => 500]);
        $this->actingAsRole('ACCOUNTANT');

        $this->give($this->discount(['amount' => 2]), [$this->tuition->id])->assertSessionHasNoErrors(); // ₹200: direct
        $this->assertEquals(200, (float) $this->tuition->fresh()->discount_amount);

        $this->give($this->discount(['amount' => 10]), [$this->tuition->id], 'Hardship')->assertSessionHasNoErrors(); // ₹1000: request
        $this->assertEquals(200, (float) $this->tuition->fresh()->discount_amount);
        $this->assertSame(1, FeeConcessionRequest::where('status', 'pending')->count());
    }

    public function test_discount_limited_to_heads_skips_other_heads()
    {
        $this->actingAsAdmin();
        $d = $this->discount(['amount' => 50, 'applies_to_head_ids' => [$this->tuitionHead->id]]);

        $this->give($d, [$this->tuition->id, $this->transport->id])->assertSessionHasNoErrors()
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 item(s) skipped'));
        $this->assertEquals(5000, (float) $this->tuition->fresh()->discount_amount);
        $this->assertEquals(0, (float) $this->transport->fresh()->discount_amount);

        $this->give($d, [$this->transport->id])->assertSessionHasErrors('fee_discount_id');
    }

    public function test_discount_outside_its_dates_is_refused()
    {
        $this->actingAsAdmin();
        $d = $this->discount(['valid_to' => now()->subDay()->toDateString()]);
        $this->give($d, [$this->tuition->id])->assertSessionHasErrors('fee_discount_id');
        $this->assertEquals(0, (float) $this->tuition->fresh()->discount_amount);
    }

    // ------------------------------------------------- discount type setup

    public function test_admin_creates_edits_and_turns_off_a_discount_type()
    {
        $this->actingAsAdmin();
        $this->post(route('fees.discounts.store'), [
            'name' => 'Sibling', 'code' => 'sibling', 'type' => 'percentage', 'amount' => 25,
            'applies_to_head_ids' => [$this->tuitionHead->id], 'needs_approval' => '1',
        ])->assertSessionHasNoErrors();

        $d = FeeDiscount::where('code', 'SIBLING')->sole();
        $this->assertTrue($d->needs_approval);
        $this->assertEquals([$this->tuitionHead->id], $d->applies_to_head_ids);

        $this->post(route('fees.discounts.update', $d->id), ['name' => 'Sibling', 'code' => 'SIBLING', 'type' => 'percentage', 'amount' => 150])
            ->assertSessionHasErrors('amount');
        $this->post(route('fees.discounts.update', $d->id), ['name' => 'Sibling 2', 'code' => 'SIBLING', 'type' => 'fixed', 'amount' => 500])
            ->assertSessionHasNoErrors();
        $this->assertFalse($d->fresh()->needs_approval);
        $this->assertNull($d->fresh()->applies_to_head_ids);

        $this->post(route('fees.discounts.toggle', $d->id));
        $this->assertFalse($d->fresh()->is_active);

        $this->get(route('fees.discounts'))->assertOk()->assertSee('Sibling 2')->assertSee('Concession register');
    }

    public function test_cashier_cannot_change_discount_types_or_fine_rules()
    {
        $this->actingAsRole('CASHIER');
        $this->post(route('fees.discounts.store'), ['name' => 'X', 'code' => 'X', 'type' => 'fixed', 'amount' => 5])->assertForbidden();
        $this->post(route('fees.fine-rules.store'), ['name' => 'X', 'fine_type' => 'Daily', 'grace_days' => 0, 'amount' => 5, 'scope' => 'school'])->assertForbidden();
        $this->get(route('fees.discounts'))->assertOk()->assertDontSee('name="needs_approval"', false);
    }

    // ----------------------------------------------------------- fine rules

    public function test_fine_rule_crud()
    {
        $this->actingAsAdmin();
        $this->post(route('fees.fine-rules.store'), ['name' => 'Head rule', 'fine_type' => 'Daily', 'grace_days' => 2, 'amount' => 10, 'scope' => 'head'])
            ->assertSessionHasErrors('fee_head_id');
        $this->post(route('fees.fine-rules.store'), [
            'name' => 'Head rule', 'fine_type' => 'Daily', 'grace_days' => 2, 'amount' => 10, 'max_amount' => 100,
            'scope' => 'head', 'fee_head_id' => $this->tuitionHead->id, 'fee_group_id' => 999,
        ])->assertSessionHasNoErrors();

        $rule = FeeFineRule::sole();
        $this->assertEquals($this->tuitionHead->id, $rule->fee_head_id);
        $this->assertNull($rule->fee_group_id);
        $this->assertStringContainsString('at most ₹100.00', $rule->summary);

        $this->post(route('fees.fine-rules.update', $rule->id), ['name' => 'School rule', 'fine_type' => 'Fixed', 'grace_days' => 0, 'amount' => 50, 'scope' => 'school'])
            ->assertSessionHasNoErrors();
        $this->assertNull($rule->fresh()->fee_head_id);
        $this->post(route('fees.fine-rules.toggle', $rule->id));
        $this->assertFalse($rule->fresh()->is_active);

        $this->get(route('fees.fine-rules'))->assertOk()->assertSee('School rule');

        $this->post(route('fees.fine-rules.delete', $rule->id));
        $this->assertSame(0, FeeFineRule::count());
    }

    public function test_head_rule_beats_school_rule_and_cap_applies()
    {
        $this->tuition->feeMaster->update(['due_date' => now()->subDays(20)->toDateString(), 'fine_amount' => 0]);
        $this->transport->feeMaster->update(['due_date' => now()->subDays(20)->toDateString(), 'fine_amount' => 0]);

        FeeFineRule::create(['name' => 'School', 'fine_type' => 'Daily', 'grace_days' => 0, 'amount' => 10, 'is_active' => true]);
        FeeFineRule::create(['name' => 'Tuition', 'fine_type' => 'Daily', 'grace_days' => 5, 'amount' => 50, 'max_amount' => 300, 'is_active' => true, 'fee_head_id' => $this->tuitionHead->id]);

        $fines = app(LateFineCalculator::class);
        $this->assertEquals(300, $fines->due($this->tuition->fresh()));   // 15 days × 50 = 750, capped at 300
        $this->assertEquals(200, $fines->due($this->transport->fresh())); // school rule: 20 × 10
    }

    public function test_group_rule_beats_school_rule_and_same_level_rules_combine()
    {
        $this->tuition->feeMaster->update(['due_date' => now()->subDays(10)->toDateString(), 'fine_amount' => 0]);
        $groupId = $this->tuition->feeMaster->feeType->fee_group_id;

        FeeFineRule::create(['name' => 'School', 'fine_type' => 'Fixed', 'grace_days' => 0, 'amount' => 999, 'is_active' => true]);
        FeeFineRule::create(['name' => 'G1', 'fine_type' => 'Fixed', 'grace_days' => 0, 'amount' => 100, 'is_active' => true, 'fee_group_id' => $groupId]);
        FeeFineRule::create(['name' => 'G2', 'fine_type' => 'Fixed', 'grace_days' => 0, 'amount' => 40, 'is_active' => true, 'fee_group_id' => $groupId]);

        $this->assertEquals(140, app(LateFineCalculator::class)->due($this->tuition->fresh()));
        config(['fees.fine_combine' => 'max']);
        $this->assertEquals(100, app(LateFineCalculator::class)->due($this->tuition->fresh()));
    }

    // -------------------------------------------------------------- siblings

    public function test_siblings_match_parent_phone_exactly_and_suggest_the_real_discount()
    {
        $this->actingAsAdmin();
        $sibling = $this->discount(['name' => 'Sibling Concession', 'code' => 'SIBLING', 'amount' => 25]);

        $this->student->guardian->update(['father_name' => 'Ramesh Kumar', 'father_phone' => '9811111111', 'mother_phone' => '9822222222']);
        $viaMother = $this->makeStudent(['first_name' => 'Asha']);
        Guardian::where('student_id', $viaMother->id)->update(['father_phone' => '9000000001', 'mother_phone' => '9822222222']);
        $sameNameOnly = $this->makeStudent(['first_name' => 'Other']);
        Guardian::where('student_id', $sameNameOnly->id)->update(['father_name' => 'Ramesh Kumar', 'father_phone' => '9000000002']);

        $json = $this->getJson(route('fees.siblings', $this->student->id))->assertOk()->json();
        $this->assertSame(1, $json['count']);
        $this->assertEquals($viaMother->id, $json['siblings'][0]['id']);
        $this->assertEquals($sibling->id, $json['siblings'][0]['discount_id']);

        $this->get(route('fees.collect', ['student_id' => $this->student->id]))->assertOk()
            ->assertSee('Asha')->assertDontSee('Eligible for 50% Sibling');
    }
}
