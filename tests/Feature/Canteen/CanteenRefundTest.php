<?php

namespace Tests\Feature\Canteen;

use App\Models\CanteenOrder;
use App\Models\CanteenWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCanteenFixtures;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * C3 / C4: voids and refunds never give back more than was paid, and only to
 * where it came from.
 */
class CanteenRefundTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures, BuildsCanteenFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCanteen();
        $this->actingAsAdmin();
    }

    private function walletOrder(float $price = 40, float $balance = 100): array
    {
        $p = $this->product(10, $price);
        $w = $this->wallet($balance);
        $this->posSale([$p->id => 1], ['wallet' => $price], $w)->assertOk();

        return [$this->lastOrder(), $w, $p];
    }

    private function refund(CanteenOrder $o, ?float $amount = null, ?string $to = null)
    {
        return $this->post(route('canteen.refunds.store'), array_filter([
            'order_id' => $o->id, 'amount' => $amount, 'refund_to' => $to, 'reason' => 'Cold food',
        ], fn ($v) => $v !== null));
    }

    private function void(CanteenOrder $o)
    {
        return $this->postJson(route('canteen.pos.void', $o->id), ['reason' => 'Wrong items']);
    }

    // ------------------------------------------------------------------- void

    public function test_void_returns_wallet_money_and_stock()
    {
        [$order, $w, $p] = $this->walletOrder(40, 100);

        $this->void($order)->assertOk()->assertJsonPath('wallet_credit', 40);

        $this->assertEquals(100, (float) $w->fresh()->balance);
        $this->assertSame(10, (int) $p->fresh()->stock_qty);
        $this->assertSame('voided', $order->fresh()->status);
        $this->assertSame('Wrong items', $order->fresh()->void_reason);
    }

    public function test_void_needs_a_reason_and_happens_once()
    {
        [$order, $w] = $this->walletOrder(40, 100);

        $this->postJson(route('canteen.pos.void', $order->id), [])->assertStatus(422);
        $this->void($order)->assertOk();
        $this->void($order)->assertStatus(422);

        $this->assertEquals(100, (float) $w->fresh()->balance);
    }

    /** C4: only the wallet's share goes back to the wallet; the cash part is handed back. */
    public function test_void_of_split_bill_returns_only_the_wallet_part()
    {
        $p = $this->product(10, 50);
        $w = $this->wallet(30);
        $this->posSale([$p->id => 1], ['wallet' => 30, 'cash' => 20], $w)->assertOk();

        $this->void($this->lastOrder())->assertOk()
            ->assertJsonPath('wallet_credit', 30)
            ->assertJsonPath('cash_back', 20);

        $this->assertEquals(30, (float) $w->fresh()->balance);
    }

    public function test_void_after_partial_refund_returns_only_the_rest()
    {
        [$order, $w] = $this->walletOrder(40, 100);
        $this->refund($order, 15)->assertSessionHasNoErrors();

        $this->void($order)->assertOk()->assertJsonPath('wallet_credit', 25);

        $this->assertEquals(100, (float) $w->fresh()->balance);
    }

    // ----------------------------------------------------------------- refund

    /** C3 */
    public function test_refund_cannot_exceed_the_bill()
    {
        [$order, $w] = $this->walletOrder(40, 100);

        $this->refund($order, 50)->assertSessionHasErrors('amount');
        $this->assertEquals(60, (float) $w->fresh()->balance);
    }

    /** C3 */
    public function test_repeated_refunds_stop_at_the_bill_total()
    {
        [$order, $w] = $this->walletOrder(40, 100);

        $this->refund($order, 30)->assertSessionHasNoErrors();
        $this->assertSame('partially_refunded', $order->fresh()->status);
        $this->refund($order, 30)->assertSessionHasErrors('amount');
        $this->refund($order, 10)->assertSessionHasNoErrors();
        $this->assertSame('refunded', $order->fresh()->status);
        $this->refund($order, 1)->assertSessionHasErrors('order_id');

        $this->assertEquals(100, (float) $w->fresh()->balance);
    }

    /** C3: a voided bill was already paid back */
    public function test_refund_after_void_is_rejected()
    {
        [$order, $w] = $this->walletOrder(40, 100);
        $this->void($order)->assertOk();

        $this->refund($order)->assertSessionHasErrors('order_id');
        $this->assertEquals(100, (float) $w->fresh()->balance);
    }

    public function test_full_refund_by_default()
    {
        [$order, $w] = $this->walletOrder(40, 100);

        $this->refund($order)->assertSessionHasNoErrors();

        $this->assertEquals(100, (float) $w->fresh()->balance);
        $this->assertDatabaseHas('canteen_refunds', ['order_id' => $order->id, 'amount' => 40, 'refund_to' => 'wallet']);
    }

    public function test_cash_bill_is_refunded_in_cash_not_to_a_wallet()
    {
        $p = $this->product(10, 40);
        $this->posSale([$p->id => 1], ['cash' => 40])->assertOk();
        $order = $this->lastOrder();

        $this->refund($order, 10, 'wallet')->assertSessionHasErrors('refund_to');
        $this->refund($order, 10)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('canteen_refunds', ['order_id' => $order->id, 'refund_to' => 'cash', 'amount' => 10]);
    }

    public function test_refund_needs_a_reason()
    {
        [$order] = $this->walletOrder();

        $this->post(route('canteen.refunds.store'), ['order_id' => $order->id, 'amount' => 5])->assertSessionHasErrors('reason');
        $this->assertDatabaseCount('canteen_refunds', 0);
    }

    public function test_refunded_money_does_not_count_against_todays_limit()
    {
        $p = $this->product(50, 60);
        $w = $this->wallet(500, ['daily_limit' => 100]);
        $this->posSale([$p->id => 1], ['wallet' => 60], $w)->assertOk();
        $this->refund($this->lastOrder())->assertSessionHasNoErrors();

        $this->posSale([$p->id => 1], ['wallet' => 60], $w)->assertOk();
    }
}
