<?php

namespace Tests\Feature\Fees;

use App\Models\AcademicSession;
use App\Models\BankAccount;
use App\Models\FeeImport;
use App\Models\FeePayment;
use App\Models\Income;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Services\Fees\FeeCredit;
use App\Services\Fees\FeeReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * FEES_UPGRADE_PLAN U6 (part 3): Import Center — check first, import all-or-nothing, undo.
 */
class ImportCenterTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private Student $a;
    private Student $b;
    private AcademicSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
        $this->session = $this->makeSession();
        $this->a = $this->makeStudent(['admission_no' => 'ADM-A', 'first_name' => 'Asha']);
        $this->b = $this->makeStudent(['admission_no' => 'ADM-B', 'first_name' => 'Bala']);
    }

    private function upload(string $type, string $csv, array $extra = [])
    {
        return $this->post(route('fees.imports.check'), array_merge([
            'type' => $type, 'file' => UploadedFile::fake()->createWithContent('data.csv', $csv),
            'session_id' => $this->session->id, 'due_date' => now()->addDays(20)->toDateString(),
        ], $extra));
    }

    private function opening(string $rows, array $extra = [])
    {
        return $this->upload('opening_balances', "admission_no,arrears_amount,advance_amount,note\r\n" . $rows, $extra);
    }

    private function receipts(string $rows, array $extra = [])
    {
        return $this->upload('past_receipts', "admission_no,amount,payment_date,payment_mode,school_receipt_no,reference\r\n" . $rows, $extra);
    }

    private function lastImport(): FeeImport
    {
        return FeeImport::latest('id')->firstOrFail();
    }

    private function clean(): void
    {
        $issues = app(FeeReconciler::class)->run();
        $this->assertSame(0, app(FeeReconciler::class)->total($issues), json_encode($issues));
    }

    private function owed(Student $s): float
    {
        return round(StudentFeeAllocation::where('student_id', $s->id)->get()->sum(fn ($a) => $a->balance), 2);
    }

    // ------------------------------------------------------------- templates and checking

    public function test_templates_download_for_both_kinds()
    {
        $this->get(route('fees.imports.template', 'opening_balances'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->assertSee('admission_no,arrears_amount,advance_amount,note');
        $this->get(route('fees.imports.template', 'past_receipts'))->assertOk()->assertSee('admission_no,amount,payment_date');
        $this->get(route('fees.imports.template', 'nonsense'))->assertNotFound();
    }

    public function test_checking_a_good_file_changes_no_fee_data_and_shows_each_row()
    {
        $this->opening("ADM-A,4500,0,Bus arrears\r\nADM-B,0,2500,Advance for Term 4\r\n")->assertRedirect();

        $import = $this->lastImport();
        $this->assertSame('checked', $import->status);
        $this->assertEquals(2, $import->row_count);
        $this->assertEquals(0, $import->error_count);
        $this->assertEquals(7000, (float) $import->total_amount);
        $this->assertSame(0, StudentFeeAllocation::count());
        $this->assertSame(0, DB::table('fee_credit_entries')->count());

        $this->get(route('fees.imports.show', $import->id))->assertOk()->assertSee('The file is ready')->assertSee('Asha')->assertSee('old dues ₹4,500.00')->assertSee('advance credit ₹2,500.00');
    }

    public function test_every_bad_row_is_named_with_its_problem()
    {
        $this->makeStudent(['admission_no' => 'ADM-C']);
        $csv = "ADM-A,abc,0,\r\nNOPE,100,0,\r\nADM-B,-5,0,\r\nADM-A,50,0,again\r\nADM-C,0,0,\r\n,10,0,\r\n";
        $this->opening($csv)->assertRedirect();

        $import = $this->lastImport();
        $this->assertEquals(6, $import->error_count);
        $detail = collect($import->report())->pluck('detail', 'row');
        $this->assertStringContainsString('"abc" is not a number', $detail[2]);
        $this->assertStringContainsString('No student with admission number NOPE', $detail[3]);
        $this->assertStringContainsString('cannot be negative', $detail[4]);
        $this->assertStringContainsString('already on row 2', $detail[5]);
        $this->assertStringContainsString('nothing to import', $detail[6]);
        $this->assertStringContainsString('No admission number', $detail[7]);

        $this->get(route('fees.imports.show', $import->id))->assertSee('cannot be imported yet');
    }

    public function test_a_file_with_problems_cannot_be_imported()
    {
        $this->opening("ADM-A,100,0,\r\nNOPE,5,0,\r\n");
        $import = $this->lastImport();

        $this->post(route('fees.imports.import', $import->id))->assertSessionHasErrors('import');
        $this->assertSame(0, StudentFeeAllocation::count());
        $this->assertSame('checked', $import->fresh()->status);
    }

    public function test_header_problems_are_reported_in_plain_words()
    {
        $this->upload('opening_balances', "student,amount\r\nADM-A,5\r\n")->assertSessionHasErrors('file');
        $this->upload('opening_balances', "admission_no,arrears_amount,colour\r\nADM-A,5,red\r\n")->assertSessionHasErrors('file');
        $this->upload('past_receipts', "admission_no,amount\r\nADM-A,5\r\n")->assertSessionHasErrors('file');
        $this->upload('opening_balances', "admission_no,arrears_amount\r\n")->assertSessionHasErrors('file');
        $this->assertSame(0, FeeImport::count());
    }

    public function test_excel_byte_order_mark_blank_lines_and_rupee_signs_are_tolerated()
    {
        $this->opening("\xEF\xBB\xBF" === '' ? '' : "ADM-A,\"₹1,200.50\",0,x\r\n\r\n,,,\r\n")->assertRedirect();
        // the BOM goes on the whole file, ahead of the header
        $this->upload('opening_balances', "\xEF\xBB\xBFadmission_no,arrears_amount\r\nADM-B,300\r\n")->assertRedirect();

        $this->assertSame(0, FeeImport::where('error_count', '>', 0)->count());
        $this->assertEquals(1200.50, (float) FeeImport::first()->total_amount);
    }

    public function test_too_many_rows_are_refused()
    {
        $rows = str_repeat("ADM-A,1,0,\r\n", 5001);
        $this->opening($rows)->assertSessionHasErrors('file');
    }

    public function test_old_dues_need_an_open_session_and_a_date()
    {
        $this->opening("ADM-A,100,0,\r\n", ['session_id' => null])->assertSessionHasErrors('session_id');
        $this->opening("ADM-A,100,0,\r\n", ['due_date' => ''])->assertSessionHasErrors('due_date');

        $this->session->update(['fees_locked_at' => now()]);
        $this->opening("ADM-A,100,0,\r\n")->assertSessionHasErrors('session_id');
    }

    public function test_only_people_who_may_configure_fees_can_check_a_file()
    {
        $this->actingAsRole('CASHIER');
        $this->opening("ADM-A,100,0,\r\n")->assertForbidden();
        $this->get(route('fees.imports'))->assertOk();
    }

    // ------------------------------------------------------------- importing opening balances

    public function test_importing_creates_old_dues_and_credit_that_the_books_agree_with()
    {
        $this->opening("ADM-A,4500,0,Bus arrears\r\nADM-B,1000,2500,Mixed\r\n");
        $import = $this->lastImport();

        $this->post(route('fees.imports.import', $import->id))->assertSessionHasNoErrors();

        $this->assertSame('imported', $import->fresh()->status);
        $a = StudentFeeAllocation::where('student_id', $this->a->id)->sole();
        $this->assertEquals(4500, (float) $a->final_amount);
        $this->assertEquals(4500, $a->gross_amount);
        $this->assertTrue((bool) $a->feeMaster->is_arrears);
        $this->assertSame($this->session->id, (int) $a->feeMaster->session_id);
        $this->assertSame(now()->addDays(20)->toDateString(), substr((string) $a->feeMaster->due_date, 0, 10));
        $this->assertEquals(4500, $this->owed($this->a));
        $this->assertEquals(1000, $this->owed($this->b));
        $this->assertEquals(2500, app(FeeCredit::class)->balance($this->b->id));
        $this->assertSame(3, DB::table('fee_import_results')->where('import_id', $import->id)->count());
        $this->clean();
    }

    public function test_imported_dues_show_on_the_due_list_and_can_be_collected()
    {
        $this->opening("ADM-A,4500,0,\r\n");
        $this->post(route('fees.imports.import', $this->lastImport()->id));

        $this->get(route('fees.due'))->assertOk()->assertSee('Asha');
        $this->post(route('fees.collect.store'), ['student_id' => $this->a->id, 'payment_mode' => 'Cash', 'fine_waiver_reason' => 'later',
            'fees' => [['item_id' => StudentFeeAllocation::sole()->id, 'amount' => 1500]]])->assertSessionHasNoErrors();
        $this->assertEquals(3000, $this->owed($this->a));
    }

    public function test_the_same_file_cannot_be_imported_twice()
    {
        $csv = "admission_no,arrears_amount\r\nADM-A,100\r\n";
        $this->upload('opening_balances', $csv);
        $this->post(route('fees.imports.import', $this->lastImport()->id));

        $this->upload('opening_balances', $csv)->assertSessionHasErrors('file');
        $this->assertEquals(100, $this->owed($this->a));
    }

    public function test_an_accountant_can_check_but_only_an_admin_can_import_or_undo()
    {
        $this->actingAsRole('ACCOUNTANT');
        $this->opening("ADM-A,100,0,\r\n")->assertRedirect();
        $id = $this->lastImport()->id;

        $this->post(route('fees.imports.import', $id))->assertForbidden();

        $this->actingAsAdmin();
        $this->post(route('fees.imports.import', $id))->assertSessionHasNoErrors();
        $this->actingAsRole('ACCOUNTANT');
        $this->post(route('fees.imports.rollback', $id), ['note' => 'oops'])->assertForbidden();
    }

    public function test_a_checked_file_can_be_discarded()
    {
        $this->opening("ADM-A,100,0,\r\n");
        $id = $this->lastImport()->id;

        $this->post(route('fees.imports.discard', $id))->assertRedirect(route('fees.imports'));
        $this->assertSame(0, FeeImport::count());
    }

    // ------------------------------------------------------------- undo

    public function test_undoing_an_import_removes_the_dues_and_the_credit()
    {
        $this->opening("ADM-A,4500,0,\r\nADM-B,0,2500,\r\n");
        $import = $this->lastImport();
        $this->post(route('fees.imports.import', $import->id));

        $this->post(route('fees.imports.rollback', $import->id), ['note' => 'Wrong file picked'])->assertSessionHasNoErrors();

        $this->assertSame('rolled_back', $import->fresh()->status);
        $this->assertSame(0, StudentFeeAllocation::count());
        $this->assertEquals(0, app(FeeCredit::class)->balance($this->b->id));
        $this->clean();

        $this->post(route('fees.imports.rollback', $import->id), ['note' => 'again'])->assertSessionHasErrors('import');
        $this->get(route('fees.imports.show', $import->id))->assertOk()->assertSee('Wrong file picked');
    }

    public function test_undo_needs_a_reason()
    {
        $this->opening("ADM-A,100,0,\r\n");
        $import = $this->lastImport();
        $this->post(route('fees.imports.import', $import->id));

        $this->post(route('fees.imports.rollback', $import->id), ['note' => ''])->assertSessionHasErrors('note');
        $this->assertSame('imported', $import->fresh()->status);
    }

    public function test_undo_is_refused_once_the_dues_have_been_paid_on()
    {
        $this->opening("ADM-A,4500,0,\r\n");
        $import = $this->lastImport();
        $this->post(route('fees.imports.import', $import->id));
        $this->post(route('fees.collect.store'), ['student_id' => $this->a->id, 'payment_mode' => 'Cash', 'fine_waiver_reason' => 'later',
            'fees' => [['item_id' => StudentFeeAllocation::sole()->id, 'amount' => 100]]]);

        $this->post(route('fees.imports.rollback', $import->id), ['note' => 'trying'])->assertSessionHasErrors('import');

        $this->assertSame('imported', $import->fresh()->status);
        $this->assertSame(1, StudentFeeAllocation::count());
    }

    public function test_undo_is_refused_once_the_credit_has_been_used()
    {
        $this->opening("ADM-B,0,2000,\r\n");
        $import = $this->lastImport();
        $this->post(route('fees.imports.import', $import->id));
        DB::table('fee_credit_entries')->insert(['student_id' => $this->b->id, 'entry_type' => 'refund', 'amount' => -1500, 'created_at' => now()]);

        $this->post(route('fees.imports.rollback', $import->id), ['note' => 'trying'])->assertSessionHasErrors('import');
        $this->assertEquals(500, app(FeeCredit::class)->balance($this->b->id));
    }

    // ------------------------------------------------------------- past receipts

    private function giveDues(Student $s, float $amount): StudentFeeAllocation
    {
        [, $m] = $this->makeFeeGroup(['Tuition' => $amount], 'T' . random_int(1, 99999));
        $m[0]->update(['due_date' => now()->subDays(60)->toDateString(), 'fine_amount' => 0]);

        return $this->allocate($s, $m[0]);
    }

    public function test_past_receipts_are_checked_against_what_the_student_owes_in_order()
    {
        $this->giveDues($this->a, 5000);
        $d1 = now()->subDays(40)->toDateString();
        $d2 = now()->subDays(30)->toDateString();

        $this->receipts("ADM-A,3000,{$d1},Cash,BK-1,\r\nADM-A,2500,{$d2},cash,BK-2,\r\nADM-A,100,{$d2},UPI,BK-1,x\r\nADM-A,50,2999-01-01,Cash,,\r\nADM-A,50,{$d2},Bitcoin,,\r\n");

        $import = $this->lastImport();
        $detail = collect($import->report())->pluck('detail', 'row');
        $this->assertSame('ok', collect($import->report())->firstWhere('row', 2)['status']);
        $this->assertStringContainsString('more than the ₹2,000.00 this student owes at this point', $detail[3]);
        $this->assertStringContainsString('BK-1 is also on row 2', $detail[4]);
        $this->assertStringContainsString('in the future', $detail[5]);
        $this->assertStringContainsString('Unknown payment mode', $detail[6]);
        $this->assertSame(0, FeePayment::count());
    }

    public function test_importing_past_receipts_records_them_without_touching_accounts_shifts_or_banks()
    {
        config(['fees.accounts.bank_account_id' => ($bank = BankAccount::create(['school_id' => 1, 'bank_name' => 'B', 'account_name' => 'A', 'account_number' => '1', 'current_balance' => 1000, 'opening_balance' => 1000, 'account_type' => 'Current']))->id]);
        $shift = DB::table('cashier_shifts')->insertGetId(['user_id' => auth()->id(), 'cashier_name' => 'C', 'opened_at' => now(), 'opening_float' => 0, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        $this->giveDues($this->a, 5000);
        $d1 = now()->subDays(40)->toDateString();
        $d2 = now()->subDays(30)->toDateString();

        $this->receipts("ADM-A,3000,{$d1},Cash,BK-1,\r\nADM-A,1500,{$d2},QR / UPI,BK-2,UTR9\r\n");
        $import = $this->lastImport();
        $this->assertEquals(0, $import->error_count);
        $this->post(route('fees.imports.import', $import->id))->assertSessionHasNoErrors();

        $this->assertSame(2, FeePayment::count());
        $first = FeePayment::where('manual_receipt_no', 'BK-1')->first();
        $this->assertSame($d1, substr((string) $first->payment_date, 0, 10));
        $this->assertSame('Cash', $first->payment_method);
        $this->assertEquals(500, $this->owed($this->a));
        $this->assertSame('UTR9', FeePayment::where('manual_receipt_no', 'BK-2')->value('transaction_id'));

        $this->assertSame(0, Income::count());                                              // not posted to Accounts
        $this->assertEquals(1000, (float) $bank->fresh()->current_balance);                 // no bank balance moved
        $this->assertEquals(0, (float) DB::table('cashier_shifts')->find($shift)->expected_cash); // not in anyone's drawer
        $this->assertSame(2, DB::table('fee_payments')->where('accounts_legacy', true)->count());
        $this->clean();
    }

    public function test_undoing_imported_receipts_reverts_them_and_restores_the_dues()
    {
        $this->giveDues($this->a, 5000);
        $this->receipts("ADM-A,2000," . now()->subDays(20)->toDateString() . ",Cash,BK-9,\r\n");
        $import = $this->lastImport();
        $this->post(route('fees.imports.import', $import->id));

        $this->post(route('fees.imports.rollback', $import->id), ['note' => 'Wrong month'])->assertSessionHasNoErrors();

        $this->assertTrue(FeePayment::withVoided()->sole()->isVoided());
        $this->assertEquals(5000, $this->owed($this->a));
        $this->clean();
    }

    public function test_a_school_receipt_number_already_in_use_is_caught_on_the_check()
    {
        $this->giveDues($this->a, 5000);
        $this->post(route('fees.collect.store'), ['student_id' => $this->a->id, 'payment_mode' => 'Cash', 'school_receipt_no' => 'BK-7', 'fine_waiver_reason' => 'later',
            'fees' => [['item_id' => StudentFeeAllocation::sole()->id, 'amount' => 100]]]);

        $this->receipts("ADM-A,100," . now()->subDay()->toDateString() . ",Cash,BK-7,\r\n");

        $this->assertStringContainsString('already used by a receipt', collect($this->lastImport()->report())->first()['detail']);
    }

    public function test_dues_then_receipts_can_be_imported_in_that_order()
    {
        $this->opening("ADM-A,4000,0,Old term\r\n");
        $this->post(route('fees.imports.import', $this->lastImport()->id));

        $this->receipts("ADM-A,1000," . now()->subDays(3)->toDateString() . ",Cash,BK-3,\r\n");
        $this->post(route('fees.imports.import', $this->lastImport()->id))->assertSessionHasNoErrors();

        $this->assertEquals(3000, $this->owed($this->a));
        $this->clean();

        // The first import can no longer be undone: a payment now sits on its dues.
        $this->post(route('fees.imports.rollback', FeeImport::where('type', 'opening_balances')->first()->id), ['note' => 'not now'])->assertSessionHasErrors('import');
    }

    public function test_the_import_center_page_lists_files_and_status()
    {
        $this->opening("ADM-A,100,0,\r\n");
        $this->get(route('fees.imports'))->assertOk()->assertSee('data.csv')->assertSee('checked, not imported')->assertSee('Download template');
    }
}
