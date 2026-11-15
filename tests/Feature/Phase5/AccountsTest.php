<?php

namespace Tests\Feature\Phase5;

use App\Models\BankAccount;
use App\Models\Expense;
use App\Models\ExpenseHead;
use App\Models\Income;
use App\Models\IncomeHead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * D3: income/expense entries move bank balances consistently, and things that
 * entries depend on cannot be deleted out from under them.
 */
class AccountsTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private BankAccount $bank;
    private IncomeHead $incomeHead;
    private ExpenseHead $expenseHead;

    protected function setUp(): void
    {
        parent::setUp();
        $school = $this->makeSchool();
        $this->actingAsAdmin();
        $this->bank = BankAccount::create(['school_id' => $school->id, 'bank_name' => 'Test Bank', 'account_name' => 'School', 'account_number' => '001', 'opening_balance' => 1000, 'current_balance' => 1000]);
        $this->incomeHead = IncomeHead::create(['school_id' => $school->id, 'name' => 'Donations']);
        $this->expenseHead = ExpenseHead::create(['school_id' => $school->id, 'name' => 'Repairs']);
    }

    private function income(float $amount, array $extra = [])
    {
        return $this->post(route('accounts.incomes.store'), array_merge([
            'name' => 'Gift', 'income_head_id' => $this->incomeHead->id, 'date' => today()->toDateString(),
            'amount' => $amount, 'school_bank_account_id' => $this->bank->id,
        ], $extra));
    }

    private function expense(float $amount, array $extra = [])
    {
        return $this->post(route('accounts.expenses.store'), array_merge([
            'name' => 'Fan', 'expense_head_id' => $this->expenseHead->id, 'date' => today()->toDateString(),
            'amount' => $amount, 'school_bank_account_id' => $this->bank->id,
        ], $extra));
    }

    public function test_income_and_expense_move_the_bank_balance_and_deletes_reverse_it()
    {
        $this->income(500)->assertSessionHasNoErrors();
        $this->expense(200)->assertSessionHasNoErrors();
        $this->assertEquals(1300, (float) $this->bank->fresh()->current_balance);

        $this->delete(route('accounts.incomes.destroy', Income::sole()->id));
        $this->delete(route('accounts.expenses.destroy', Expense::sole()->id));
        $this->assertEquals(1000, (float) $this->bank->fresh()->current_balance);
    }

    public function test_cash_entries_do_not_touch_any_bank()
    {
        $this->income(500, ['school_bank_account_id' => null])->assertSessionHasNoErrors();
        $this->assertEquals(1000, (float) $this->bank->fresh()->current_balance);
    }

    public function test_invoice_numbers_must_be_unique()
    {
        $this->income(100, ['invoice_number' => 'R-1'])->assertSessionHasNoErrors();
        $this->income(100, ['invoice_number' => 'R-1'])->assertSessionHasErrors('invoice_number');

        $this->assertSame(1, Income::count());
        $this->assertEquals(1100, (float) $this->bank->fresh()->current_balance);
    }

    public function test_amount_must_be_positive()
    {
        $this->income(-50)->assertSessionHasErrors('amount');
        $this->expense(0)->assertSessionHasErrors('amount');
        $this->assertEquals(1000, (float) $this->bank->fresh()->current_balance);
    }

    public function test_bank_account_with_entries_cannot_be_deleted()
    {
        $this->income(100);

        $this->delete(route('accounts.bank-accounts.destroy', $this->bank->id))->assertSessionHas('error');
        $this->assertNotNull($this->bank->fresh());
    }

    public function test_heads_in_use_cannot_be_deleted()
    {
        $this->income(100);

        $this->delete(route('accounts.income-heads.destroy', $this->incomeHead->id))->assertSessionHas('error');
        $this->assertNotNull($this->incomeHead->fresh());
    }

    public function test_error_messages_show_on_pages_without_their_own()
    {
        $this->income(100);
        $this->from(route('accounts.bank-accounts.index'))
            ->delete(route('accounts.bank-accounts.destroy', $this->bank->id))
            ->assertRedirect(route('accounts.bank-accounts.index'));

        $this->get(route('accounts.bank-accounts.index'))->assertOk()->assertSee('cannot be removed');
    }
}
