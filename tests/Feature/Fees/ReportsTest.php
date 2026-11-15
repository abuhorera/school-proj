<?php

namespace Tests\Feature\Fees;

use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Models\User;
use App\Services\Fees\FeeReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * FEES_UPGRADE_PLAN U7 (part 1): fee reports and CSV export.
 */
class ReportsTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private User $admin;
    private Student $asha;
    private Student $ravi;
    private StudentFeeAllocation $ashaTuition;
    private StudentFeeAllocation $ashaBus;
    private StudentFeeAllocation $raviTuition;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->actingAsAdmin();
        [$c5, $s5] = $this->makeClassWithSection('Class 5', 'A');
        [$c6, $s6] = $this->makeClassWithSection('Class 6', 'A');
        $this->asha = $this->makeStudent(['first_name' => 'Asha', 'admission_no' => 'R-ASHA'], $c5, $s5);
        $this->ravi = $this->makeStudent(['first_name' => 'Ravi', 'admission_no' => 'R-RAVI'], $c6, $s6);

        [, $t] = $this->makeFeeGroup(['Tuition' => 10000], 'Term');
        [, $b] = $this->makeFeeGroup(['Bus' => 3000], 'Transport');
        foreach ([$t[0], $b[0]] as $m) {
            $m->update(['due_date' => now()->subDays(40)->toDateString(), 'fine_amount' => 0]);
        }
        $this->ashaTuition = $this->allocate($this->asha, $t[0]);
        $this->ashaBus = $this->allocate($this->asha, $b[0]);
        $this->raviTuition = $this->allocate($this->ravi, $t[0]);
    }

    private function pay(StudentFeeAllocation $a, float $amount, string $mode = 'Cash', array $extra = [])
    {
        return $this->post(route('fees.collect.store'), array_merge([
            'student_id' => $a->student_id, 'payment_mode' => $mode, 'fine_waiver_reason' => 'later',
            'fees' => [['item_id' => $a->id, 'amount' => $amount]],
        ], $extra))->assertSessionHasNoErrors();
    }

    private function report(string $key, array $filters = []): array
    {
        return app(FeeReportService::class)->build($key, array_merge(['from' => now()->startOfMonth(), 'to' => now()], $filters));
    }

    private function total(array $report): float
    {
        return (float) end($report['totals']);
    }

    private function collections(): void
    {
        $this->pay($this->ashaTuition, 4000);                  // Cash
        $this->pay($this->ashaBus, 1000, 'QR / UPI');
        $this->pay($this->raviTuition, 2500, 'Cash', ['is_split_tender' => 1, 'tender_cash' => 1000, 'tender_bank' => 1500]);
    }

    // ------------------------------------------------------------- numbers

    public function test_every_collection_report_adds_up_to_the_same_total()
    {
        $this->collections();

        foreach (['heads', 'classes', 'cashiers', 'modes', 'receipts'] as $key) {
            $this->assertEquals(7500, $this->total($this->report($key)), $key);
        }
    }

    public function test_by_head_splits_the_money_by_fee_head_and_shows_fine_and_advance()
    {
        $this->collections();
        $this->post(route('fees.credit.advance'), ['student_id' => $this->ravi->id, 'amount' => 600, 'payment_mode' => 'Cash']);

        $report = $this->report('heads');
        $byName = collect($report['rows'])->mapWithKeys(fn ($r) => [$r[0] => $r[2]]);

        $this->assertEquals(6500, $byName['Tuition']);  // 4000 + 2500
        $this->assertEquals(1000, $byName['Bus']);
        $this->assertEquals(600, $byName['Advance kept as fee credit']);
        $this->assertEquals(8100, $this->total($report));
        $this->assertEquals(8100, $this->total($this->report('modes')));
    }

    public function test_by_class_by_cashier_and_by_mode()
    {
        $this->collections();

        $classes = collect($this->report('classes')['rows'])->mapWithKeys(fn ($r) => [$r[0] => $r[2]]);
        $this->assertEquals(5000, $classes['Class 5']);
        $this->assertEquals(2500, $classes['Class 6']);

        $cashiers = $this->report('cashiers')['rows'];
        $this->assertCount(1, $cashiers);
        $this->assertSame($this->admin->name, $cashiers[0][0]);


    }

    public function test_split_receipts_are_counted_by_the_mode_of_each_part()
    {
        $this->collections();
        $modes = collect($this->report('modes')['rows'])->mapWithKeys(fn ($r) => [$r[0] => $r[2]]);

        $this->assertEquals(5000, $modes['Cash']);          // 4000 + 1000 (cash part of the split)
        $this->assertEquals(1000, $modes['QR / UPI']);
        $this->assertEquals(1500, $modes['Bank Transfer']);
        $this->assertArrayNotHasKey('Split (Mixed)', $modes->all());
    }

    public function test_reverted_receipts_and_other_periods_are_left_out()
    {
        $this->collections();
        $this->post(route('fees.revert-payment', FeePayment::where('payment_method', 'QR / UPI')->first()->id), ['revert_reason' => 'duplicate']);
        $old = FeePayment::first();
        DB::table('fee_payments')->where('id', $old->id)->update(['payment_date' => now()->subMonths(3)]);

        $this->assertEquals(2500, $this->total($this->report('receipts'))); // only Ravi's split remains in this month
        $this->assertEquals(4000, $this->total($this->report('receipts', ['from' => now()->subMonths(4), 'to' => now()->subMonths(2)])));
    }

    public function test_filters_narrow_every_collection_report_the_same_way()
    {
        $this->collections();
        $f = ['class_id' => $this->ravi->latestEnrollment->class_id];

        foreach (['heads', 'classes', 'cashiers', 'receipts'] as $key) {
            $this->assertEquals(2500, $this->total($this->report($key, $f)), $key);
        }
        // The mode filter matches the receipt's own mode; a split receipt is filed under "Split (Mixed)".
        $this->assertEquals(4000, $this->total($this->report('receipts', ['mode' => 'Cash'])));
        $this->assertEquals(2500, $this->total($this->report('receipts', ['mode' => 'Split (Mixed)'])));
        $this->assertEquals(0, $this->total($this->report('receipts', ['cashier_id' => $this->admin->id + 99])));
    }

    public function test_receipts_without_a_cashier_are_named_as_such()
    {
        $this->collections();
        DB::table('fee_payments')->update(['received_by' => null]);

        $this->assertStringContainsString('No cashier', $this->report('cashiers')['rows'][0][0]);
    }

    public function test_concession_register_lists_approved_concessions_in_the_period()
    {
        $discount = \App\Models\FeeDiscount::create(['school_id' => 1, 'name' => 'Merit', 'code' => 'MER', 'type' => 'fixed', 'amount' => 1000, 'is_active' => true]);
        $this->post(route('fees.apply-discount'), ['student_fee_id' => $this->ashaTuition->id, 'fee_discount_id' => $discount->id, 'item_ids' => [$this->ashaTuition->id], 'reason' => 'Topper']);

        $r = $this->report('concessions');
        $this->assertCount(1, $r['rows']);
        $this->assertSame('Merit', $r['rows'][0][3]);
        $this->assertSame('Topper', $r['rows'][0][4]);
        $this->assertEquals(1000, $this->total($r));
        $this->assertCount(0, $this->report('concessions', ['from' => now()->subMonths(5), 'to' => now()->subMonths(4)])['rows']);
    }

    public function test_fine_register_shows_fine_collected_and_waived()
    {
        $this->ashaTuition->feeMaster->update(['fine_amount' => 300]);
        $this->post(route('fees.collect.store'), ['student_id' => $this->asha->id, 'payment_mode' => 'Cash', 'fees' => [['item_id' => $this->ashaTuition->id, 'amount' => 1000, 'fine' => 200]], 'fine_waiver_reason' => 'first_late'])->assertSessionHasNoErrors();

        $r = $this->report('fines');
        $this->assertEquals(200, $r['rows'][0][4]);                  // collected
        $this->assertEquals(-100, $r['rows'][1][4]);                 // waived at the counter
        $this->assertEquals(100, $this->total($r));                  // net
    }

    public function test_outstanding_by_class_counts_unpaid_fees_overdue_and_leavers()
    {
        $this->pay($this->ashaTuition, 4000);
        $this->ravi->update(['status' => 'transferred']);

        $rows = collect($this->report('outstanding')['rows'])->keyBy(0);
        $this->assertEquals(6000 + 3000, $rows['Class 5'][2]);       // Asha: 6000 tuition + 3000 bus
        $this->assertEquals(9000, $rows['Class 5'][3]);              // all past their due date
        $this->assertEquals(10000, $rows['Class 6'][2]);
        $this->assertEquals(10000, $rows['Class 6'][4]);             // Ravi left
        $this->assertEquals(19000, $this->report('outstanding')['totals'][2]);
    }

    // ------------------------------------------------------------- page and export

    public function test_the_page_shows_the_chosen_report_and_totals()
    {
        $this->collections();

        $this->get(route('fees.reports', ['report' => 'heads']))->assertOk()->assertSee('Collection by fee head')->assertSee('7,500.00')->assertSee('Tuition');
        $this->get(route('fees.reports', ['report' => 'classes', 'class_id' => $this->asha->latestEnrollment->class_id]))->assertOk()->assertSee('Class 5')->assertDontSee('Class 6</td>', false);
        $this->get(route('fees.reports', ['report' => 'nonsense']))->assertOk()->assertSee('Collection by fee head');
    }

    public function test_csv_export_downloads_the_same_numbers_with_a_header_and_total()
    {
        $this->collections();
        $r = $this->get(route('fees.reports.export', ['key' => 'heads']))->assertOk();

        $this->assertStringStartsWith('text/csv', $r->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename="fee-heads-', $r->headers->get('Content-Disposition'));
        $csv = $r->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF" . '"Fee head",Receipts,Amount', $csv);
        $this->assertStringContainsString('Tuition,2,6500.00', $csv);
        $this->assertStringContainsString('Total,3,7500.00', $csv);
    }

    public function test_csv_never_lets_a_name_run_as_a_formula()
    {
        $svc = app(FeeReportService::class);
        $csv = $svc->toCsv(['title' => 't', 'columns' => ['Name', 'Amount'], 'rows' => [['=HYPERLINK("http://evil")', 5.0], ['+1', 2.5], ['-x', 1.0], ['@sum', 1.0], ['Plain', 3.0]], 'totals' => null, 'money' => [1]]);

        foreach (["'=HYPERLINK", "'+1", "'-x", "'@sum"] as $needle) {
            $this->assertStringContainsString($needle, $csv);
        }
        $this->assertStringContainsString('Plain,3.00', $csv);
    }

    public function test_period_must_make_sense()
    {
        $this->get(route('fees.reports', ['from' => '2026-05-10', 'to' => '2026-05-01']))->assertSessionHasErrors('to');
        $this->get(route('fees.reports', ['from' => '2020-01-01', 'to' => '2026-01-01']))->assertStatus(422);
        $this->get(route('fees.reports.export', ['key' => 'nonsense']))->assertNotFound();
    }

    public function test_only_accountants_and_admins_can_open_reports()
    {
        $this->collections();
        $this->actingAsRole('ACCOUNTANT');
        $this->get(route('fees.reports'))->assertOk();
        $this->get(route('fees.reports.export', ['key' => 'receipts']))->assertOk();

        $this->actingAsRole('CASHIER');
        $this->get(route('fees.reports'))->assertForbidden();
        $this->get(route('fees.reports.export', ['key' => 'receipts']))->assertForbidden();
        $this->get(route('fees.transactions'))->assertOk()->assertDontSee('Export CSV');
    }

    public function test_the_transactions_page_exports_a_real_csv_instead_of_a_dead_button()
    {
        $this->get(route('fees.transactions'))->assertOk()->assertSee('Export CSV')->assertDontSee('Not available yet: Export transactions');
    }
}
