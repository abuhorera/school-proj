<?php

namespace Tests\Feature\Canteen;

use App\Models\CanteenWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuildsCanteenFixtures;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Wallet top-ups, adjustments, leavers, and the wallet screens that used a
 * non-existent column (C5, C9).
 */
class CanteenWalletTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures, BuildsCanteenFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCanteen();
        $this->actingAsAdmin();
    }

    // ------------------------------------------------------------- C9 screens

    public function test_open_a_wallet()
    {
        $student = $this->makeStudent();

        $this->post(route('canteen.wallets.open'), [
            'holder_type' => 'student', 'holder_id' => $student->id, 'initial_balance' => 250,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $w = CanteenWallet::sole();
        $this->assertSame('CW-' . (100000 + $w->id), $w->wallet_no);
        $this->assertSame($w->wallet_no, $w->wallet_number);
        $this->assertEquals(250, (float) $w->balance);
        $this->assertDatabaseHas('canteen_transactions', ['wallet_id' => $w->id, 'type' => 'topup', 'balance_before' => 0, 'balance_after' => 250]);
    }

    public function test_cannot_open_two_wallets_for_one_student()
    {
        $student = $this->makeStudent();
        $this->post(route('canteen.wallets.open'), ['holder_type' => 'student', 'holder_id' => $student->id]);
        $this->post(route('canteen.wallets.open'), ['holder_type' => 'student', 'holder_id' => $student->id])->assertSessionHas('error');

        $this->assertSame(1, CanteenWallet::count());
    }

    public function test_wallet_list_search_and_pages_render()
    {
        $w = $this->wallet(10);

        $this->get(route('canteen.wallets', ['q' => $w->wallet_no]))->assertOk()->assertSee($w->wallet_no);
        $this->get(route('canteen.wallets.show', $w->id))->assertOk()->assertSee($w->wallet_no);
    }

    public function test_pin_is_saved_hashed_in_the_real_columns()
    {
        $w = $this->wallet(10);

        $this->post(route('canteen.wallets.pin', $w->id), ['pin' => '2468', 'pin_requirement' => 'always'])->assertSessionHasNoErrors();

        $w->refresh();
        $this->assertSame('always', $w->pin_mode);
        $this->assertTrue(Hash::check('2468', $w->pin));
        $this->assertTrue($w->checkPin('2468'));
    }

    // -------------------------------------------------------- top-up / adjust

    public function test_topup_writes_ledger_with_balances()
    {
        $w = $this->wallet(50);

        $this->postJson(route('canteen.pos.topup'), ['wallet_id' => $w->id, 'amount' => 100])
            ->assertOk()->assertJsonPath('balance', 150);

        $this->assertDatabaseHas('canteen_transactions', ['wallet_id' => $w->id, 'type' => 'topup', 'amount' => 100, 'balance_before' => 50, 'balance_after' => 150]);
    }

    public function test_cannot_top_up_frozen_or_left_wallets()
    {
        $frozen = $this->wallet(0, ['status' => 'frozen']);
        $left = $this->wallet(0, ['status' => 'holder_left']);

        $this->postJson(route('canteen.pos.topup'), ['wallet_id' => $frozen->id, 'amount' => 100])->assertStatus(422);
        $this->post(route('canteen.wallets.topup', $left->id), ['amount' => 100])->assertSessionHasErrors('wallet_id');

        $this->assertEquals(0, (float) $frozen->fresh()->balance);
        $this->assertEquals(0, (float) $left->fresh()->balance);
    }

    public function test_topup_amount_must_be_positive()
    {
        $w = $this->wallet(0);

        $this->postJson(route('canteen.pos.topup'), ['wallet_id' => $w->id, 'amount' => -50])->assertStatus(422);
        $this->assertEquals(0, (float) $w->fresh()->balance);
    }

    public function test_adjustment_rules()
    {
        $w = $this->wallet(40);

        $this->post(route('canteen.wallets.adjust', $w->id), ['direction' => 'debit', 'amount' => 50, 'reason' => 'Correction'])->assertSessionHasErrors('amount');
        $this->post(route('canteen.wallets.adjust', $w->id), ['direction' => 'credit', 'amount' => 10])->assertSessionHasErrors('reason');
        $this->post(route('canteen.wallets.adjust', $w->id), ['direction' => 'debit', 'amount' => 15, 'reason' => 'Double top-up'])->assertSessionHasNoErrors();

        $this->assertEquals(25, (float) $w->fresh()->balance);
        $this->assertDatabaseHas('canteen_transactions', ['wallet_id' => $w->id, 'type' => 'adjustment', 'direction' => 'debit', 'amount' => 15, 'balance_after' => 25]);
    }

    // ---------------------------------------------------------------- leavers

    public function test_leaver_pay_back_closes_the_wallet()
    {
        $w = $this->wallet(120, ['status' => 'holder_left']);

        $this->post(route('canteen.leavers.payBack', $w->id))->assertSessionHasNoErrors();

        $w->refresh();
        $this->assertEquals(0, (float) $w->balance);
        $this->assertSame('closed', $w->status);
        $this->post(route('canteen.leavers.payBack', $w->id))->assertSessionHasErrors('wallet');
    }

    public function test_only_leaver_wallets_can_be_paid_out()
    {
        $w = $this->wallet(120);

        $this->post(route('canteen.leavers.forfeit', $w->id))->assertSessionHasErrors('wallet');
        $this->assertEquals(120, (float) $w->fresh()->balance);
    }

    public function test_leaver_transfer()
    {
        $from = $this->wallet(80, ['status' => 'holder_left']);
        $to = $this->wallet(20);

        $this->post(route('canteen.leavers.transfer', $from->id), ['target_wallet_id' => $from->id])->assertSessionHasErrors('target_wallet_id');
        $this->post(route('canteen.leavers.transfer', $from->id), ['target_wallet_id' => $to->id])->assertSessionHasNoErrors();

        $this->assertEquals(0, (float) $from->fresh()->balance);
        $this->assertEquals(100, (float) $to->fresh()->balance);
    }

    public function test_leaver_transfer_to_inactive_wallet_is_rejected()
    {
        $from = $this->wallet(80, ['status' => 'holder_left']);
        $to = $this->wallet(20, ['status' => 'frozen']);

        $this->post(route('canteen.leavers.transfer', $from->id), ['target_wallet_id' => $to->id])->assertSessionHasErrors('target_wallet_id');
        $this->assertEquals(80, (float) $from->fresh()->balance);
    }
}
