<?php

namespace Tests\Feature\Canteen;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuildsCanteenFixtures;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Canteen POS sales (CanteenLedger::sale). Bug IDs refer to docs/BUGFIX_PLAN.md.
 */
class CanteenPosTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures, BuildsCanteenFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCanteen();
        $this->actingAsAdmin();
    }

    // ------------------------------------------------------------ happy paths

    public function test_cash_sale_creates_order_and_reduces_stock()
    {
        $p = $this->product(10, 20);

        $this->posSale([$p->id => 2], ['cash' => 40])->assertOk()->assertJsonPath('success', true);

        $this->assertSame(8, (int) $p->fresh()->stock_qty);
        $order = $this->lastOrder();
        $this->assertEquals(40, (float) $order->net_total);
        $this->assertEquals(40, (float) $order->cash_amount);
        $this->assertSame('completed', $order->status);
    }

    /** The real POS sends {tender: "wallet"}; this used to be read as cash and the wallet was never charged. */
    public function test_wallet_sale_from_the_pos_debits_the_wallet()
    {
        $p = $this->product(10, 20);
        $w = $this->wallet(100);

        $this->posSale([$p->id => 2], ['wallet' => 40], $w)->assertOk()->assertJsonPath('balance', 60);

        $this->assertEquals(60, (float) $w->fresh()->balance);
        $this->assertDatabaseHas('canteen_transactions', [
            'wallet_id' => $w->id, 'type' => 'purchase', 'direction' => 'debit', 'amount' => 40, 'balance_before' => 100, 'balance_after' => 60,
        ]);
    }

    public function test_legacy_payment_method_field_still_works()
    {
        $p = $this->product(10, 20);
        $w = $this->wallet(100);

        $this->postJson(route('canteen.pos.sale'), [
            'lines' => [['product_id' => $p->id, 'qty' => 2]], 'payment_method' => 'wallet', 'wallet_id' => $w->id,
        ])->assertOk();

        $this->assertEquals(60, (float) $w->fresh()->balance);
    }

    public function test_split_wallet_and_cash()
    {
        $p = $this->product(10, 50);
        $w = $this->wallet(30);

        $this->posSale([$p->id => 1], ['wallet' => 30, 'cash' => 20], $w)->assertOk();

        $order = $this->lastOrder();
        $this->assertSame('split', $order->payment_method);
        $this->assertEquals(30, (float) $order->wallet_amount);
        $this->assertEquals(20, (float) $order->cash_amount);
        $this->assertEquals(0, (float) $w->fresh()->balance);
    }

    public function test_price_comes_from_the_menu_not_the_request()
    {
        $p = $this->product(10, 20);

        $this->postJson(route('canteen.pos.sale'), [
            'lines' => [['product_id' => $p->id, 'qty' => 1, 'price' => 1]],
            'payments' => [['tender' => 'cash', 'amount' => 1]],
        ])->assertStatus(422);

        $this->assertDatabaseCount('canteen_orders', 0);
    }

    /** A retried request (same sale reference) must not charge twice. */
    public function test_same_sale_reference_is_charged_once()
    {
        $p = $this->product(10, 20);
        $w = $this->wallet(100);
        $uuid = 'sale-ref-123';

        $first = $this->posSale([$p->id => 1], ['wallet' => 20], $w, ['client_uuid' => $uuid])->assertOk();
        $again = $this->posSale([$p->id => 1], ['wallet' => 20], $w, ['client_uuid' => $uuid])->assertOk()->assertJsonPath('replayed', true);

        $this->assertSame($first->json('order.id'), $again->json('order.id'));
        $this->assertDatabaseCount('canteen_orders', 1);
        $this->assertEquals(80, (float) $w->fresh()->balance);
        $this->assertSame(9, (int) $p->fresh()->stock_qty);
    }

    // ----------------------------------------------------- rejections (C1/C2/C6/C7)

    public function test_insufficient_wallet_balance_is_declined()
    {
        $p = $this->product(10, 20);
        $w = $this->wallet(0);

        $this->posSale([$p->id => 3], ['wallet' => 60], $w)->assertStatus(422);

        $this->assertDatabaseCount('canteen_orders', 0);
    }

    /** C1: a declined sale must not consume stock */
    public function test_declined_sale_keeps_stock()
    {
        $p = $this->product(8, 20);
        $w = $this->wallet(0);

        $this->postJson(route('canteen.pos.sale'), [
            'lines' => [['product_id' => $p->id, 'qty' => 3]],
            'payment_method' => 'wallet',
            'wallet_id' => $w->id,
        ])->assertStatus(422);

        $this->assertSame(8, (int) $p->fresh()->stock_qty);
    }

    /** C2: negative quantities must be rejected */
    public function test_negative_quantity_is_rejected()
    {
        $p = $this->product(95, 10);

        $this->postJson(route('canteen.pos.sale'), [
            'lines' => [['product_id' => $p->id, 'qty' => -5]],
            'payment_method' => 'cash',
        ])->assertStatus(422);

        $this->assertSame(95, (int) $p->fresh()->stock_qty);
        $this->assertDatabaseCount('canteen_orders', 0);
    }

    public function test_fractional_or_huge_quantities_are_rejected()
    {
        $p = $this->product(100, 10);

        $this->posSale([$p->id => 1.5], ['cash' => 15])->assertStatus(422);
        $this->posSale([$p->id => 51], ['cash' => 510])->assertStatus(422);
        $this->assertDatabaseCount('canteen_orders', 0);
    }

    /** C6: cannot sell more than is in stock */
    public function test_cannot_oversell_stock()
    {
        $p = $this->product(2, 10);

        $this->postJson(route('canteen.pos.sale'), [
            'lines' => [['product_id' => $p->id, 'qty' => 5]],
            'payment_method' => 'cash',
        ])->assertStatus(422);

        $this->assertSame(2, (int) $p->fresh()->stock_qty);
    }

    public function test_overselling_allowed_when_the_school_turns_the_stop_off()
    {
        $this->setting('stop_sales_at_zero_stock', '0');
        $p = $this->product(1, 10);

        $this->posSale([$p->id => 3], ['cash' => 30])->assertOk();
        $this->assertSame(-2, (int) $p->fresh()->stock_qty);
    }

    public function test_sold_out_and_unavailable_items_are_rejected()
    {
        $soldOut = $this->product(10, 10, ['is_sold_out' => 1]);
        $off = $this->product(10, 10, ['is_available' => 0]);

        $this->posSale([$soldOut->id => 1], ['cash' => 10])->assertStatus(422)->assertJsonValidationErrors('lines');
        $this->posSale([$off->id => 1], ['cash' => 10])->assertStatus(422);
        $this->assertDatabaseCount('canteen_orders', 0);
    }

    /** C7: tenders must add up to the bill */
    public function test_payments_must_equal_the_bill()
    {
        $p = $this->product(10, 50);

        $this->posSale([$p->id => 1], ['cash' => 10])->assertStatus(422)->assertJsonValidationErrors('payments');
        $this->posSale([$p->id => 1], ['cash' => 500])->assertStatus(422);
        $this->assertDatabaseCount('canteen_orders', 0);
    }

    /** C7: discounts are bounded and need a reason */
    public function test_discount_rules()
    {
        $p = $this->product(10, 100);

        $this->posSale([$p->id => 1], ['cash' => 90], null, ['discount' => 10])->assertStatus(422)->assertJsonValidationErrors('discount_reason');
        $this->posSale([$p->id => 1], ['cash' => 0], null, ['discount' => 150, 'discount_reason' => 'Too much'])->assertStatus(422);

        $this->setting('max_discount_pct', '20');
        $this->posSale([$p->id => 1], ['cash' => 70], null, ['discount' => 30, 'discount_reason' => 'Staff meal'])->assertStatus(422);
        $this->posSale([$p->id => 1], ['cash' => 80], null, ['discount' => 20, 'discount_reason' => 'Staff meal'])->assertOk();

        $this->assertEquals(80, (float) $this->lastOrder()->net_total);
    }

    public function test_walk_in_cannot_pay_by_wallet()
    {
        $p = $this->product(10, 20);

        $this->posSale([$p->id => 1], ['wallet' => 20])->assertStatus(422)->assertJsonValidationErrors('payments');
    }

    public function test_cash_can_be_switched_off()
    {
        $this->setting('enable_cash_at_pos', '0');
        $p = $this->product(10, 20);

        $this->posSale([$p->id => 1], ['cash' => 20])->assertStatus(422);
        $this->posSale([$p->id => 1], ['upi' => 20])->assertOk();
    }

    // -------------------------------------------------------- wallet controls

    public function test_frozen_or_left_wallet_cannot_pay()
    {
        $p = $this->product(10, 20);

        $this->posSale([$p->id => 1], ['wallet' => 20], $this->wallet(100, ['status' => 'frozen', 'frozen_reason' => 'Lost card']))
            ->assertStatus(422)->assertJsonFragment(['message' => 'Wallet is frozen: Lost card']);
        $this->posSale([$p->id => 1], ['wallet' => 20], $this->wallet(100, ['status' => 'holder_left']))->assertStatus(422);
    }

    public function test_daily_limit_is_enforced()
    {
        $p = $this->product(50, 60);
        $w = $this->wallet(500, ['daily_limit' => 100]);

        $this->posSale([$p->id => 1], ['wallet' => 60], $w)->assertOk();
        $this->posSale([$p->id => 1], ['wallet' => 60], $w)->assertStatus(422)->assertJsonValidationErrors('payments');

        $this->assertEquals(440, (float) $w->fresh()->balance);
    }

    public function test_parent_limits_override_the_wallet_limit()
    {
        $p = $this->product(50, 60);
        $w = $this->wallet(500, ['daily_limit' => 1000, 'parent_daily_limit' => 50]);

        $this->posSale([$p->id => 1], ['wallet' => 60], $w)->assertStatus(422);

        $w2 = $this->wallet(500, ['parent_txn_limit' => 50]);
        $this->posSale([$p->id => 1], ['wallet' => 60], $w2)->assertStatus(422);
        $this->posSale([$p->id => 1], ['wallet' => 50, 'cash' => 10], $w2)->assertOk();
    }

    public function test_pin_is_required_when_the_wallet_asks_for_it()
    {
        $p = $this->product(10, 120);
        $w = $this->wallet(500, ['pin' => Hash::make('4321'), 'pin_mode' => 'above_amount', 'pin_above_amount' => 100]);

        $this->posSale([$p->id => 1], ['wallet' => 120], $w)->assertStatus(422)->assertJsonValidationErrors('pin');
        $this->posSale([$p->id => 1], ['wallet' => 120], $w, ['pin' => '0000'])->assertStatus(422);
        $this->posSale([$p->id => 1], ['wallet' => 120], $w, ['pin' => '4321'])->assertOk();

        $this->assertEquals(380, (float) $w->fresh()->balance);
    }

    public function test_holder_lookup_reports_real_limits_and_pin_mode()
    {
        $w = $this->wallet(500, ['daily_limit' => 200, 'pin_mode' => 'always', 'pin' => Hash::make('1111')]);
        $p = $this->product(10, 50);
        $this->posSale([$p->id => 1], ['wallet' => 50], $w, ['pin' => '1111']);

        $this->postJson(route('canteen.pos.holder'), ['wallet_id' => $w->id])
            ->assertOk()
            ->assertJsonPath('holder.daily_left', 150)
            ->assertJsonPath('holder.pin_mode', 'always')
            ->assertJsonPath('holder.wallet_number', $w->wallet_no);
    }
}
