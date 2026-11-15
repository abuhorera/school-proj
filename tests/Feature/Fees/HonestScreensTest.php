<?php

namespace Tests\Feature\Fees;

use App\Models\AcademicSession;
use App\Models\FeePayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * FEES_UPGRADE_PLAN U0: fee screens show real data and never claim that
 * unbuilt features succeeded.
 */
class HonestScreensTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private function feeViews(): array
    {
        return glob(resource_path('views/fees/*.blade.php'));
    }

    // ------------------------------------------------------- static guards

    /** A button must never pretend something happened. */
    public function test_no_fee_screen_fakes_success_with_alert()
    {
        $fake = '/alert\(\s*[\'"][^\'"]*(executed|generated|sent|verified|simulated|successfully|Downloading|Exporting|Re-syncing|Printing|Reprinting|modal open|modal opened)/i';

        foreach ($this->feeViews() as $file) {
            $this->assertDoesNotMatchRegularExpression($fake, file_get_contents($file), basename($file) . ' fakes a success message');
        }
    }

    public function test_known_fake_figures_are_gone()
    {
        $banned = [
            'yugschool@icici',            // hard-coded UPI payee
            '₹48,500',                    // "cash in counter safe"
            '01 Oct 2026 (35 Days)',      // "unpaid since"
            'Quarter 3 Composite',
            'HDFC Primary (A/C',
            'System Audit Hash',
            '42000, 78000, 65000',        // fake trend chart
            'data: [65, 25, 7, 3]',       // fake mode chart
            'Session: 2026-2027',
            '100% Instant Receipt Sent',
            'Use Wallet Balance',
            'name="target_bank_account_id"',
        ];

        foreach ($this->feeViews() as $file) {
            $html = file_get_contents($file);
            foreach ($banned as $text) {
                $this->assertStringNotContainsString($text, $html, basename($file) . " still contains '{$text}'");
            }
        }
    }

    /** Every not-yet-built button says which upgrade step will deliver it. */
    public function test_disabled_feature_buttons_name_their_upgrade_step()
    {
        $count = 0;
        foreach ($this->feeViews() as $file) {
            preg_match_all('/<button[^>]*data-planned="([^"]*)"[^>]*>/', file_get_contents($file), $m);
            foreach ($m[0] as $i => $tag) {
                $count++;
                $this->assertMatchesRegularExpression('/^U[0-7]$/', $m[1][$i], basename($file));
                $this->assertStringContainsString('disabled', $tag, basename($file));
                $this->assertStringContainsString('Not available yet', $tag, basename($file));
            }
        }
        $this->assertGreaterThanOrEqual(1, $count); // most placeholder buttons are real now; the rest still name their step
    }

    // ------------------------------------------------------ rendered pages

    private function payments(): array
    {
        $this->actingAsAdmin();
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition Fee' => 10000, 'Lab Fee' => 2000], 'Term 1');
        $tuition = $this->allocate($student, $masters[0]);
        $lab = $this->allocate($student, $masters[1]);
        $masters[0]->update(['due_date' => now()->subDays(10)->toDateString()]);

        $this->post(route('fees.collect.store'), ['student_id' => $student->id, 'payment_mode' => 'Cash', 'fees' => [['item_id' => $tuition->id, 'amount' => 1000]], 'fine_waiver_reason' => 'later']);
        $this->post(route('fees.collect.store'), ['student_id' => $student->id, 'is_split_tender' => 1, 'tender_cash' => 200, 'tender_upi' => 300, 'fees' => [['item_id' => $lab->id, 'amount' => 500]]]);

        return [$student, $tuition, $lab];
    }

    public function test_dashboard_charts_and_defaulters_use_real_data()
    {
        [$student] = $this->payments();

        $response = $this->get(route('fees.dashboard'))->assertOk();

        $trend = $response->viewData('trend');
        $this->assertCount(15, $trend);
        $this->assertEquals(1500, $trend->last()['amount']);

        $modes = $response->viewData('modeSplit');
        $this->assertEquals(1200, $modes['Cash']['amount']);   // 1000 cash + 200 cash part of split
        $this->assertEquals(300, $modes['UPI']['amount']);
        $this->assertEquals(80.0, $modes['Cash']['pct']);

        $top = $response->viewData('defaulters')->first();
        $this->assertSame($student->id, $top->id);
        $this->assertEquals(10500, $top->fee_due);
        $response->assertSee(now()->subDays(10)->format('d M Y'))->assertSee('(10 days)');
    }

    public function test_due_list_shows_real_groups_and_filters_work()
    {
        $this->actingAsAdmin();
        [$class5, $a] = $this->makeClassWithSection('Class 5', 'A');
        [$class6, $c] = $this->makeClassWithSection('Class 6', 'C');
        $s5 = $this->makeStudent(['first_name' => 'Asha'], $class5, $a);
        $s6 = $this->makeStudent(['first_name' => 'Ravi'], $class6, $c);
        [$term, $termMasters] = $this->makeFeeGroup(['Tuition' => 1000], 'Term Fees');
        [$bus, $busMasters] = $this->makeFeeGroup(['Bus' => 300], 'Transport');
        $this->allocate($s5, $termMasters[0]);
        $this->allocate($s5, $busMasters[0]);
        $this->allocate($s6, $termMasters[0]);

        $this->get(route('fees.due'))->assertOk()->assertSee('Term Fees')->assertSee('Transport')->assertSee('Asha')->assertSee('Ravi');
        $this->get(route('fees.due', ['section_id' => $c->id]))->assertOk()->assertSee('Ravi')->assertDontSee('Asha');

        $byGroup = $this->get(route('fees.due', ['fee_group_id' => $bus->id]))->assertOk()->assertSee('Asha')->assertDontSee('Ravi');
        $this->assertEquals(300, $byGroup->viewData('dueStudents')->first()->feeAllocations->sum(fn ($x) => $x->balance));
    }

    public function test_audit_page_shows_real_counts()
    {
        [, $tuition] = $this->payments();
        DB::table('cashier_shifts')->insert([
            'user_id' => auth()->id(), 'cashier_name' => 'Me', 'opened_at' => now(), 'opening_float' => 500,
            'expected_cash' => 700, 'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post(route('fees.revert-payment', FeePayment::first()->id), ['revert_reason' => 'duplicate']);

        $this->get(route('fees.audit'))->assertOk()
            ->assertViewHas('receiptCount', 1)
            ->assertViewHas('voidedCount', 1)
            ->assertViewHas('cashInDrawers', 1200.0)
            ->assertSee('Reverted')
            ->assertSee('Not available yet');
    }

    public function test_fine_rules_page_computes_per_group()
    {
        $this->payments();
        DB::table('fee_fine_rules')->insert(['school_id' => 1, 'name' => 'Flat', 'fine_type' => 'Fixed', 'grace_days' => 0, 'amount' => 250, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        $stats = $this->get(route('fees.fine-rules'))->assertOk()->assertSee('Late fine due today, by fee group')->viewData('groupStats');

        $this->assertEquals(250, collect($stats)->first()['fine']);
    }

    public function test_receipt_shows_the_current_session()
    {
        $this->payments();
        AcademicSession::query()->update(['is_current' => false]);
        AcademicSession::create(['school_id' => 1, 'name' => '2027-28', 'is_current' => true]);

        $this->get(route('fees.receipt', FeePayment::first()->id))->assertOk()->assertSee('Session: 2027-28');
    }

    public function test_upi_qr_only_with_the_schools_own_upi_id()
    {
        [$student] = $this->payments();
        $url = route('fees.collect', ['admission_no' => $student->admission_no]);

        config(['fees.upi.vpa' => null]);
        $this->get($url)->assertOk()->assertSee('No school UPI ID is set up')->assertDontSee('id="dynamic_upi_qr_img"', false);

        config(['fees.upi.vpa' => 'school@okbank', 'fees.upi.payee_name' => 'Test School']);
        $this->get($url)->assertOk()->assertSee('school@okbank')->assertSee('Pays Test School')->assertSee('id="dynamic_upi_qr_img"', false);
    }

    public function test_collect_page_has_no_dead_controls()
    {
        [$student] = $this->payments();

        $this->get(route('fees.collect', ['admission_no' => $student->admission_no]))->assertOk()
            ->assertDontSee('id="useWallet"', false)
            ->assertDontSee('name="target_bank_account_id"', false)
            ->assertSee(AcademicSession::currentName());
    }
}
