<?php

namespace Tests\Concerns;

use App\Models\CanteenOrder;
use App\Models\CanteenProduct;
use App\Models\CanteenSetting;
use App\Models\CanteenWallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

trait BuildsCanteenFixtures
{
    protected function setUpCanteen(): void
    {
        DB::table('canteen_outlets')->insert(['id' => 1, 'name' => 'Main', 'code' => 'MAIN', 'created_at' => now(), 'updated_at' => now()]);
    }

    protected function product(int $stock = 10, float $price = 20, array $attrs = []): CanteenProduct
    {
        return CanteenProduct::create(array_merge([
            'name' => 'Item ' . random_int(100, 999),
            'price' => $price,
            'track_stock' => 1,
            'stock_qty' => $stock,
        ], $attrs));
    }

    protected function wallet(float $balance, array $attrs = []): CanteenWallet
    {
        return CanteenWallet::create(array_merge([
            'wallet_no' => 'CW-' . random_int(100000, 999999),
            'holder_type' => 'student',
            'holder_id' => random_int(1, 999999),
            'balance' => $balance,
            'daily_limit' => 100000, // column is NOT NULL; effectively "no cap" for tests
        ], $attrs));
    }

    protected function setting(string $key, string $value): void
    {
        CanteenSetting::set($key, $value);
    }

    /** A sale posted exactly the way the POS screen sends it. */
    protected function posSale(array $lines, array $payments, ?CanteenWallet $wallet = null, array $extra = []): TestResponse
    {
        return $this->postJson(route('canteen.pos.sale'), array_merge([
            'client_uuid' => (string) \Illuminate\Support\Str::uuid(),
            'buyer' => $wallet ? ['scan' => $wallet->wallet_no, 'photo_confirmed' => true] : ['type' => 'walk_in'],
            'lines' => collect($lines)->map(fn ($qty, $id) => ['product_id' => $id, 'qty' => $qty])->values()->all(),
            'payments' => collect($payments)->map(fn ($amount, $tender) => ['tender' => $tender, 'amount' => $amount])->values()->all(),
        ], $extra));
    }

    protected function lastOrder(): CanteenOrder
    {
        return CanteenOrder::latest('id')->firstOrFail();
    }
}
