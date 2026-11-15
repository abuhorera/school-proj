<?php

namespace Tests\Feature\Fees;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Collect Fees page, UI plan phase P0: things that were visibly wrong on screen and must stay fixed.
 */
class CollectPageUiTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
        $this->student = $this->makeStudent(['first_name' => 'Kabir', 'admission_no' => 'UI-001']);
        [, $m] = $this->makeFeeGroup(['Tuition' => 10000], 'Term');
        $m[0]->update(['due_date' => null]);
        $this->allocate($this->student, $m[0]);
    }

    /** The page's behaviour lives in public/js/collect-fees.js; the page itself only passes it server values. */
    private function js(): string
    {
        return file_get_contents(public_path('js/collect-fees.js'));
    }

    private function html(): string
    {
        return $this->get(route('fees.collect', ['admission_no' => 'UI-001']))->assertOk()->getContent();
    }

    public function test_the_whatsapp_label_prints_the_phone_not_template_code()
    {
        $this->student->guardian->update(['father_phone' => '9910011001']);
        $html = $this->html();

        $this->assertStringContainsString('Queue WhatsApp receipt (+91 9910011001)', $html);
        $this->assertStringNotContainsString('__raw_block', $html);
        $this->assertStringNotContainsString('@php', $html);
        $this->assertStringNotContainsString('@endphp', $html);
        $this->assertStringNotContainsString('$waPhone', $html);
    }

    public function test_a_missing_phone_is_said_in_words()
    {
        $this->student->guardian->update(['father_phone' => null, 'mother_phone' => null]);

        $this->assertStringContainsString('Queue WhatsApp receipt (no parent mobile on file)', $this->html());
    }

    public function test_there_is_no_wallet_on_the_fee_counter()
    {
        $html = $this->html();

        $this->assertStringNotContainsString('Wallet Balance', $html);
        $this->assertStringNotContainsString('tender_wallet', $html);
        $this->assertStringNotContainsString('Wallet (₹)', $html);
    }

    public function test_a_fee_without_a_due_date_says_so_instead_of_inventing_one()
    {
        $html = $this->html();

        $this->assertStringContainsString('No due date', $html);
        $this->assertStringNotContainsString('05 Jan, 2026', $html);
    }

    public function test_the_page_loads_the_styles_for_the_classes_it_uses()
    {
        $html = $this->html();
        $this->assertStringContainsString('css/collect-compat.css', $html);

        $css = file_get_contents(public_path('css/collect-compat.css'));
        foreach (['.btn-info', '.btn-outline-info', '.btn-outline-secondary', '.btn-link', '.btn-xs', '.form-inline', '.form-row', '.custom-control', '.custom-switch', '.alert', '.flex-xl-row', '.rounded-pill'] as $class) {
            $this->assertStringContainsString($class, $css, "{$class} is used by the page but has no style");
        }
    }

    public function test_the_filter_box_has_one_search_field_and_one_clear_button()
    {
        $html = $this->html();

        $this->assertSame(1, substr_count($html, 'id="admission_no_input"'));
        $this->assertSame(1, substr_count($html, 'name="search"'));
        $this->assertStringContainsString('Only students who owe fees', $html);
        $this->assertStringNotContainsString('title="Clear search and filters"', $html);
    }

    public function test_the_credit_card_is_one_quiet_line_until_there_is_credit()
    {
        $this->assertDoesNotMatchRegularExpression('/<details[^>]*id="fee-credit-card"[^>]*\bopen\b/', $this->html());

        \Illuminate\Support\Facades\DB::table('fee_credit_entries')->insert(['student_id' => $this->student->id, 'entry_type' => 'advance', 'amount' => 500, 'created_at' => now()]);
        $this->assertMatchesRegularExpression('/<details[^>]*id="fee-credit-card"[^>]*\bopen\b/', $this->html());
    }

    public function test_the_page_has_no_alert_boxes_and_shows_notices_in_the_page()
    {
        $html = $this->html();

        $this->assertStringNotContainsString("alert('", $html);
        $this->assertStringNotContainsString('alert("', $html);
        $this->assertStringContainsString('id="pos-toasts"', $html);
        $this->assertStringContainsString('id="rapid-help"', $html);
        $this->assertStringNotContainsString('Tally', $html);
    }

    /** A stray brace made the whole inline script fail to load once, which no PHP test noticed. */
    public function test_the_inline_script_has_balanced_braces_and_brackets()
    {
        $script = $this->js();
        $this->assertNotEmpty($script);
        $this->assertStringContainsString('window.COLLECT', $this->html());
        $this->assertStringContainsString('js/collect-fees.js', $this->html());

        $code = preg_replace('#/\*.*?\*/#s', '', $script);                       // block comments
        $code = preg_replace('#(?<![:\'"\\\\])//[^\n]*#', '', $code);          // line comments
        $code = preg_replace('/`(?:\\\\.|[^`\\\\])*`/s', '``', $code);          // template literals
        $code = preg_replace("/'(?:\\\\.|[^'\\\\\\n])*'/", "''", $code);        // single-quoted strings
        $code = preg_replace('/"(?:\\\\.|[^"\\\\\\n])*"/', '""', $code);        // double-quoted strings
        $code = preg_replace('#/(?![/*])(?:\\\\.|[^/\\\\\n])+/[gimuy]*#', '/r/', $code); // regex literals

        $this->assertGreaterThan(80, substr_count($code, '{'), 'the check must really be reading the page script');

        foreach (['{' => '}', '(' => ')', '[' => ']'] as $open => $close) {
            $this->assertSame(substr_count($code, $open), substr_count($code, $close), "unbalanced {$open}{$close} in the page script");
        }
    }

    // ------------------------------------------------------------- P1: layout and hierarchy

    public function test_the_student_bar_leads_with_what_is_due_now_including_late_fine()
    {
        $alloc = \App\Models\StudentFeeAllocation::where('student_id', $this->student->id)->first();
        $alloc->feeMaster->update(['due_date' => now()->subDays(10)->toDateString(), 'fine_amount' => 250]);

        $r = $this->get(route('fees.collect', ['admission_no' => 'UI-001']))->assertOk();
        $r->assertSee('id="student-bar"', false)->assertSee('Due now')->assertSee('₹10,250.00')->assertSee('Fees ₹10,000.00 + late fine ₹250.00');
        $this->assertMatchesRegularExpression('/id="due-now" data-due="10250.00"/', $r->getContent());
    }

    public function test_there_are_four_totals_and_no_six_tile_block()
    {
        $html = $this->html();

        $this->assertSame(1, substr_count($html, 'class="psb-stats"'));
        foreach (['Assigned', 'Paid', 'Concession', 'Late fine'] as $label) {
            $this->assertStringContainsString("<dt>{$label}</dt>", $html);
        }
        $this->assertStringNotContainsString('class="finance-pill', $html);
        $this->assertStringNotContainsString('Net Outstanding Balance Due', $html);
    }

    public function test_no_student_details_are_invented()
    {
        $this->student->guardian->update(['father_name' => null, 'father_phone' => null]);
        $this->student->update(['dob' => null]);
        $html = $this->html();

        $this->assertStringNotContainsString('Suresh Mishra', $html);
        $this->assertStringNotContainsString('22 Nov, 2021', $html);
        $this->assertStringContainsString('Roll —', $html);
    }

    public function test_the_session_shown_is_the_real_one_not_a_fixed_year()
    {
        \App\Models\AcademicSession::query()->update(['name' => '2031-32']);
        $html = $this->html();

        $this->assertStringContainsString('Session 2031-32', $html);
        $this->assertStringNotContainsString('Session 2026-2027', $html);
    }

    public function test_groups_that_owe_start_open_and_settled_ones_start_closed()
    {
        // a second, fully paid group
        [, $paid] = $this->makeFeeGroup(['Lab' => 500], 'Lab');
        $lab = $this->allocate($this->student, $paid[0]);
        $this->post(route('fees.collect.store'), ['student_id' => $this->student->id, 'payment_mode' => 'Cash', 'fine_waiver_reason' => 'later', 'fees' => [['item_id' => $lab->id, 'amount' => 500]]]);

        $html = $this->html();
        preg_match_all('/class="fee-group-header [^"]*"[^>]*id="feeGroupHeader(\d)"/s', $html, $headers);
        $this->assertSame(2, preg_match_all('/class="fee-group-body"/', $html), 'two groups');
        $this->assertMatchesRegularExpression('/id="feeGroupBody1"\s*>/', $html);                       // owing group: open
        $this->assertMatchesRegularExpression('/id="feeGroupBody2"\s*style="display: none;"/', $html);   // settled group: closed
        $this->assertStringContainsString('1 to pay · 1 settled', $html);
    }

    public function test_the_pay_bar_offers_pay_all_and_pay_selected_and_starts_with_nothing_ticked()
    {
        $html = $this->html();

        $this->assertStringContainsString('id="pos-paybar"', $html);
        $this->assertStringContainsString('Pay all due ₹10,000.00', $html);
        $this->assertMatchesRegularExpression('/id="collect-selected-btn"[^>]*disabled/', $html);   // nothing ticked yet
        $this->assertStringNotContainsString('Collect Selected', $html);
        $this->assertStringContainsString('function payAllDue()', $this->js());
        $this->assertStringContainsString('function initPayBar()', $this->js());
    }

    public function test_when_nothing_is_owed_the_page_says_so_and_pay_all_is_off()
    {
        $alloc = \App\Models\StudentFeeAllocation::where('student_id', $this->student->id)->first();
        $this->post(route('fees.collect.store'), ['student_id' => $this->student->id, 'payment_mode' => 'Cash', 'fine_waiver_reason' => 'later', 'fees' => [['item_id' => $alloc->id, 'amount' => 10000]]]);
        $html = $this->html();

        $this->assertStringContainsString('Nothing due', $html);
        $this->assertStringContainsString('All fees are settled', $html);
        $this->assertMatchesRegularExpression('/id="pay-all-btn"[^>]*disabled/', $html);
    }

    public function test_a_cashier_without_collect_rights_gets_no_pay_bar()
    {
        $this->actingAsRole('TEACHER');
        $r = $this->get(route('fees.collect', ['admission_no' => 'UI-001']));

        // a role that may not even view fees is refused; one that may view but not collect sees no pay controls
        $this->assertTrue(in_array($r->getStatusCode(), [200, 403], true));
        if ($r->getStatusCode() === 200) {
            $r->assertDontSee('id="pos-paybar"', false);
        }
    }

    public function test_the_credit_shows_as_a_chip_next_to_the_amount_due()
    {
        \Illuminate\Support\Facades\DB::table('fee_credit_entries')->insert(['student_id' => $this->student->id, 'entry_type' => 'advance', 'amount' => 750, 'created_at' => now()]);

        $this->html();
        $this->get(route('fees.collect', ['admission_no' => 'UI-001']))->assertSee('Credit ₹750.00');
    }

    public function test_the_student_bar_comes_before_the_fee_list_and_the_history_comes_after()
    {
        $html = $this->html();
        $bar = strpos($html, 'id="student-bar"');
        $dues = strpos($html, 'id="pos-dues"');
        $history = strpos($html, 'Payment history');

        $this->assertNotFalse($bar);
        $this->assertLessThan($dues, $bar);
        $this->assertLessThan($history, $dues);
    }

    // ------------------------------------------------------------- P2: the fee list

    private function fee(string $name, float $amount, ?int $daysFromToday)
    {
        [, $m] = $this->makeFeeGroup([$name => $amount], 'G-' . $name);
        $m[0]->update(['due_date' => $daysFromToday === null ? null : now()->addDays($daysFromToday)->toDateString(), 'fine_amount' => 0]);

        return $this->allocate($this->student, $m[0]);
    }

    private function payItem($item, float $amount): void
    {
        $this->post(route('fees.collect.store'), ['student_id' => $this->student->id, 'payment_mode' => 'Cash', 'fine_waiver_reason' => 'later', 'fees' => [['item_id' => $item->id, 'amount' => $amount]]]);
    }

    public function test_the_table_has_calm_columns()
    {
        $html = $this->html();

        foreach (['<th>Fee</th>', '<th>Due</th>', '>Amount</th>', '>Paid</th>', '>Balance</th>'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        foreach (['<th>Status</th>', '<th>Discount</th>', '<th>Fine</th>', '<th>Fees Type</th>'] as $gone) {
            $this->assertStringNotContainsString($gone, $html);
        }
    }

    public function test_due_dates_say_how_late_or_how_soon()
    {
        $this->fee('LateFee', 100, -12);
        $this->fee('YesterdayFee', 100, -1);
        $this->fee('TodayFee', 100, 0);
        $this->fee('SoonFee', 100, 3);
        $this->fee('FarFee', 100, 40);
        $html = $this->html();

        $this->assertStringContainsString('12 days late', $html);
        $this->assertStringContainsString('1 day late', $html);
        $this->assertStringContainsString('due today', $html);
        $this->assertStringContainsString('in 3 days', $html);
        $this->assertStringNotContainsString('in 40 days', $html);
        $this->assertStringContainsString('No due date', $html);
    }

    public function test_rows_get_an_edge_colour_by_state_not_a_red_background()
    {
        $this->fee('LateOne', 100, -5);
        $this->fee('OpenOne', 100, 20);
        $part = $this->fee('PartOne', 100, 20);
        $this->payItem($part, 40);
        $html = $this->html();

        foreach (['edge-late', 'edge-open', 'edge-partial'] as $edge) {
            $this->assertStringContainsString($edge, $html);
        }
        $this->assertStringNotContainsString('table-danger', $html);
    }

    public function test_a_paid_fee_has_a_green_edge_and_no_lateness_chip()
    {
        $f = $this->fee('OldFee', 100, -30);
        $this->payItem($f, 100);
        $html = $this->html();

        $this->assertStringContainsString('edge-paid', $html);
        $this->assertStringNotContainsString('30 days late', $html);
    }

    public function test_cleared_fees_say_where_they_went_and_cannot_be_ticked()
    {
        $carried = $this->fee('CarriedFee', 100, -90);
        $written = $this->fee('WrittenFee', 100, -90);
        $carried->forceFill(['status' => 'carried', 'final_amount' => 0])->save();
        $written->forceFill(['status' => 'written_off', 'final_amount' => 0])->save();
        $html = $this->html();

        $this->assertStringContainsString('Moved to arrears', $html);
        $this->assertStringContainsString('Written off', $html);
        $this->assertStringNotContainsString('data-item-id="' . $carried->id . '"', $html);
        $this->assertStringNotContainsString('data-item-id="' . $written->id . '"', $html);
    }

    public function test_amount_balance_and_concession_are_explained_in_the_row()
    {
        $f = $this->fee('DiscFee', 1000, -3);
        $f->feeMaster->update(['fine_amount' => 75]);
        $f->forceFill(['discount_amount' => 200, 'final_amount' => 800])->save();
        $html = $this->html();

        $this->assertStringContainsString('₹200.00 concession', $html);
        $this->assertStringContainsString('incl. ₹75.00 late fine', $html);
    }

    public function test_the_receipts_link_counts_receipts()
    {
        $f = $this->fee('PaidTwice', 300, 10);
        $this->payItem($f, 100);
        $this->payItem($f, 50);
        $html = $this->html();

        $this->assertStringContainsString('2 receipts', $html);
        $this->assertStringContainsString('receipts-link', $html);
    }

    public function test_the_row_menu_holds_waive_and_remove_and_the_old_icons_are_gone()
    {
        $f = $this->fee('MenuFee', 100, -9);
        $f->feeMaster->update(['fine_amount' => 20]);
        $html = $this->html();

        $this->assertStringContainsString('row-menu', $html);
        $this->assertStringContainsString('Waive late fine', $html);
        $this->assertStringContainsString('Remove this fee', $html);
        $this->assertStringNotContainsString('title="Waive Fine"', $html);
    }

    public function test_group_headers_show_what_is_still_to_pay_and_checkboxes_are_labelled()
    {
        $this->fee('HeaderFee', 250, 5);
        $html = $this->html();

        $this->assertMatchesRegularExpression('/₹[\d,]+\.\d\d due/', $html);
        $this->assertStringContainsString('aria-label="Select HeaderFee"', $html);
    }

    public function test_rows_can_be_ticked_by_clicking_anywhere_on_them()
    {
        $html = $this->html();

        $this->assertStringContainsString('function initFeeRows()', $this->js());
        $this->assertStringContainsString('tr.fee-row', $this->js());
        $this->assertStringContainsString('is-selected', $this->js());
    }

    // ------------------------------------------------------------- P6: code structure

    public function test_the_view_is_split_into_page_partial_style_and_script()
    {
        $view = file_get_contents(resource_path('views/fees/collect.blade.php'));

        $this->assertLessThan(900, substr_count($view, "\n"), 'the page view should stay small');
        $this->assertStringNotContainsString('<style>', $view);
        $this->assertStringContainsString("@include('fees.partials.collect_modals')", $view);
        $this->assertSame(2, substr_count($view, '<script'), 'one config block and one script file');
        $this->assertFileExists(public_path('css/collect-page.css'));
        $this->assertFileExists(public_path('js/collect-fees.js'));
        $this->assertFileExists(resource_path('views/fees/partials/collect_modals.blade.php'));
    }

    public function test_the_static_script_has_no_unrendered_blade_and_gets_its_values_from_collect()
    {
        $js = $this->js();

        foreach (['@js', '@json', '{{', '@php'] as $leak) {
            $this->assertStringNotContainsString($leak, $js);
        }
        $html = $this->html();
        foreach (['upiVpa', 'upiName', 'fineQuoteUrl', 'sectionsUrl', 'collectUrl', 'suggestUrl'] as $key) {
            $this->assertStringContainsString($key . ':', $html);
            $this->assertStringContainsString('COLLECT.' . $key, $js);
        }
        $this->assertStringContainsString('collect-fees.js?v=', $html);
    }

    public function test_every_dialog_the_page_opens_still_renders()
    {
        $html = $this->html();

        foreach (['collectFeeModal', 'applyDiscountModal', 'waiveFineModal', 'revertPaymentModal', 'removeItemModal', 'fifoLumpSumModal'] as $id) {
            $this->assertSame(1, substr_count($html, 'id="' . $id . '"'), $id);
        }
    }

    // ------------------------------------------------------------- P5: phones and accessibility

    public function test_the_menu_slides_over_the_page_on_phones_and_the_toggle_says_so()
    {
        $html = $this->html();

        $this->assertStringContainsString('id="sidebar-toggle"', $html);
        $this->assertStringContainsString('aria-controls="main-sidebar"', $html);
        $this->assertStringContainsString('aria-label="Show or hide the menu"', $html);
        $this->assertStringContainsString('id="sidebar-backdrop"', $html);
        $this->assertMatchesRegularExpression('/@media \(max-width: 767px\)\s*\{\s*#main-sidebar \{ position: fixed/', $html);
        $this->assertStringContainsString('mobile-open', $html);
    }

    public function test_only_one_script_defines_the_menu_toggle()
    {
        $this->assertStringNotContainsString('function toggleSidebarCollapse', file_get_contents(public_path('js/app.js')));
        $this->assertSame(1, substr_count($this->html(), 'function toggleSidebarCollapse'));
    }

    public function test_the_header_leaves_room_on_small_phones()
    {
        $html = $this->html();

        $this->assertStringContainsString('hdr-sub', $html);
        $this->assertMatchesRegularExpression('/@media \(max-width: 480px\)\s*\{[^}]*header > div/s', $html);
    }

    public function test_payment_lines_carry_labels_so_they_can_stack_on_phones()
    {
        $html = $this->html();

        foreach (['Fee', 'Due', 'Paying now', 'Late fine'] as $label) {
            $this->assertStringContainsString('data-label="' . $label . '"', $this->js());
        }
        $css = file_get_contents(public_path('css/collect-compat.css'));
        $this->assertStringContainsString('@media (max-width: 575px)', $css);
        $this->assertStringContainsString('#collectFeeModal .pay-lines thead { display: none; }', $css);
        $this->assertStringContainsString('@media (pointer: coarse)', $css);
        $this->assertStringContainsString('focus-visible', $css);
        $this->assertStringContainsString('prefers-reduced-motion', $css);
    }

    // ------------------------------------------------------------- P4: find a student

    public function test_the_search_comes_first_and_is_a_combobox()
    {
        $html = $this->html();

        $this->assertLessThan(strpos($html, 'id="class_id"'), strpos($html, 'id="admission_no_input"'));
        foreach (['role="combobox"', 'aria-controls="find-results"', 'role="listbox"', 'id="find-status"', 'aria-live="polite"'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertStringContainsString('function initStudentFinder()', $this->js());
        $this->assertStringContainsString('student-suggestions', $html);
        $this->assertStringContainsString('for="class_id"', $html);
    }

    public function test_suggestions_say_who_class_and_what_is_due()
    {
        $json = $this->getJson(route('fees.student-suggestions', ['q' => 'Kab']))->assertOk()->json();

        $this->assertCount(1, $json);
        $this->assertSame('UI-001', $json[0]['admission_no']);
        $this->assertSame('Kabir', explode(' ', $json[0]['name'])[0]);
        $this->assertEquals(10000.0, $json[0]['due']);
    }

    public function test_the_student_list_says_no_dues_instead_of_a_red_zero()
    {
        $alloc = \App\Models\StudentFeeAllocation::where('student_id', $this->student->id)->first();
        $this->payItem($alloc, 10000);
        $html = $this->get(route('fees.collect', ['class_id' => $this->student->latestEnrollment->class_id]))->assertOk()->getContent();

        $this->assertStringContainsString('No dues', $html);
        $list = substr($html, strpos($html, 'no-hover pos-filtered-list-card'));
        $this->assertStringNotContainsString('₹0.00', substr($list, 0, strpos($list, '</table>')));
    }

    // ------------------------------------------------------------- P3: the payment dialog

    public function test_the_dialog_names_the_student_and_lists_fees_first()
    {
        $html = $this->html();

        $this->assertStringContainsString('for Kabir', $html);
        $this->assertStringContainsString('UI-001', $html);
        $this->assertLessThan(strpos($html, 'id="payment_mode_select"'), strpos($html, 'id="payment-details-body"'));
        $this->assertStringNotContainsString('<th style="padding: 9px 12px;">Discount</th>', $html);
    }

    public function test_payment_modes_are_buttons_that_drive_one_hidden_select()
    {
        $html = $this->html();

        foreach (['Cash', 'QR / UPI', 'Card / POS', 'Cheque', 'Bank Transfer', 'Other'] as $mode) {
            $this->assertStringContainsString('data-mode="' . $mode . '"', $html);
            $this->assertStringContainsString('<option value="' . $mode . '"', $html);
        }
        $this->assertSame(1, substr_count($html, 'id="payment_mode_select"'));
        $this->assertStringContainsString('role="radiogroup"', $html);
        $this->assertStringContainsString('aria-checked="true"', $html);
    }

    public function test_rare_options_sit_in_a_collapsed_more_options_block()
    {
        $html = $this->html();

        $this->assertStringContainsString('<details class="pay-more">', $html);   // no "open" attribute
        $more = substr($html, strpos($html, 'class="pay-more"'));
        $more = substr($more, 0, strpos($more, '</details>'));
        foreach (['enableSplitTender', 'school_receipt_no', 'special_note'] as $field) {
            $this->assertStringContainsString($field, $more);
        }
        $this->assertStringNotContainsString('payment_date', $more);   // the date changes fines, so it stays visible
    }

    public function test_the_total_and_buttons_share_one_footer()
    {
        $html = $this->html();
        $footer = substr($html, strpos($html, 'pay-footer'));
        $footer = substr($footer, 0, strpos($footer, '</form>'));

        $this->assertStringContainsString('id="total-payable"', $footer);
        $this->assertStringContainsString('Save &amp; print receipt', $footer);
        $this->assertSame(1, substr_count($html, 'id="total-payable"'));
        $this->assertStringNotContainsString('Total Payable:', $html);
    }
}
