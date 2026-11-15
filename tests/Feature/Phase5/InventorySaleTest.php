<?php

namespace Tests\Feature\Phase5;

use App\Models\InventoryItem;
use App\Models\InventorySale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * D1: inventory POS prices come from the item, stock is checked, all or nothing.
 */
class InventorySaleTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSchool();
        $this->actingAsAdmin();
    }

    private function item(int $stock, float $selling, float $unit = 5): InventoryItem
    {
        return InventoryItem::create(['name' => 'Notebook ' . random_int(1, 999), 'stock_quantity' => $stock, 'selling_price' => $selling, 'unit_price' => $unit]);
    }

    private function sell(array $cart, array $extra = [])
    {
        return $this->post(route('school.inventory.sales.store'), array_merge([
            'billing_mode' => 'school',
            'buyer_type' => 'Walk-in',
            'payment_mode' => 'Cash',
            'cart_data' => json_encode($cart),
        ], $extra));
    }

    public function test_sale_uses_the_item_price_not_the_browser_price()
    {
        $item = $this->item(10, 45);

        $this->sell([['item_id' => $item->id, 'qty' => 2, 'price' => 1, 'tax' => 0]])->assertSessionHas('success');

        $sale = InventorySale::sole();
        $this->assertEquals(90, (float) $sale->net_amount);
        $this->assertDatabaseHas('inventory_sale_items', ['inventory_sale_id' => $sale->id, 'unit_price' => 45, 'quantity' => 2]);
        $this->assertSame(8, (int) $item->fresh()->stock_quantity);
        $this->assertSame('INV/POS/' . date('Y') . '/' . str_pad((string) $sale->id, 5, '0', STR_PAD_LEFT), $sale->invoice_no);
    }

    public function test_unit_price_is_used_when_no_selling_price()
    {
        $item = $this->item(10, 0, 12);

        $this->sell([['item_id' => $item->id, 'qty' => 1]]);

        $this->assertEquals(12, (float) InventorySale::sole()->net_amount);
    }

    public function test_cannot_sell_more_than_in_stock_and_nothing_is_saved()
    {
        $a = $this->item(10, 10);
        $b = $this->item(1, 10);

        $this->sell([['item_id' => $a->id, 'qty' => 2], ['item_id' => $b->id, 'qty' => 3]])->assertSessionHas('error');

        $this->assertDatabaseCount('inventory_sales', 0);
        $this->assertSame(10, (int) $a->fresh()->stock_quantity);
        $this->assertSame(1, (int) $b->fresh()->stock_quantity);
    }

    public function test_bad_quantities_are_rejected()
    {
        $item = $this->item(10, 10);

        $this->sell([['item_id' => $item->id, 'qty' => -3]])->assertSessionHas('error');
        $this->sell([['item_id' => $item->id, 'qty' => 1.5]])->assertSessionHas('error');
        $this->sell([])->assertSessionHas('error');

        $this->assertDatabaseCount('inventory_sales', 0);
        $this->assertSame(10, (int) $item->fresh()->stock_quantity);
    }

    public function test_discount_cannot_exceed_the_bill()
    {
        $item = $this->item(10, 10);

        $this->sell([['item_id' => $item->id, 'qty' => 1]], ['discount_amount' => 50])->assertSessionHas('error');
        $this->sell([['item_id' => $item->id, 'qty' => 2]], ['discount_amount' => 5])->assertSessionHas('success');

        $this->assertEquals(15, (float) InventorySale::sole()->net_amount);
    }

    public function test_vendor_billing_needs_a_vendor()
    {
        $item = $this->item(10, 10);

        $this->sell([['item_id' => $item->id, 'qty' => 1]], ['billing_mode' => 'vendor'])->assertSessionHasErrors('vendor_id');
        $this->assertDatabaseCount('inventory_sales', 0);
    }

    public function test_duplicate_lines_are_merged_for_the_stock_check()
    {
        $item = $this->item(3, 10);

        $this->sell([['item_id' => $item->id, 'qty' => 2], ['item_id' => $item->id, 'qty' => 2]])->assertSessionHas('error');
        $this->assertSame(3, (int) $item->fresh()->stock_quantity);
    }
}
