<?php

namespace Tests\Feature\Fees;

use App\Models\FeePayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * B8: shifts belong to a cashier and count every payment mode.
 * B13: WhatsApp receipts are queued, never reported as sent.
 */
class CashierShiftTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = $this->actingAsAdmin();
    }

    private function openShift(?User $user = null, float $float = 0): int
    {
        return DB::table('cashier_shifts')->insertGetId([
            'user_id' => ($user ?? $this->me)->id, 'cashier_name' => ($user ?? $this->me)->name,
            'opened_at' => now(), 'opening_float' => $float, 'status' => 'open',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function payOne(string $mode, float $amount = 1000): void
    {
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Fee' => $amount], 'G' . random_int(1, 99999));
        $alloc = $this->allocate($student, $masters[0]);

        $this->post(route('fees.collect.store'), [
            'student_id' => $student->id, 'payment_mode' => $mode,
            'fees' => [['item_id' => $alloc->id, 'amount' => $amount]],
        ])->assertSessionHasNoErrors();
    }

    public function test_every_payment_mode_is_counted()
    {
        $id = $this->openShift();

        $this->payOne('Cash', 100);
        $this->payOne('Card / POS', 200);
        $this->payOne('QR / UPI', 300);
        $this->payOne('Bank Transfer', 400);
        $this->payOne('Cheque', 500);
        $this->payOne('Other', 600);

        $s = DB::table('cashier_shifts')->find($id);
        $this->assertEquals(100, (float) $s->expected_cash);
        $this->assertEquals(200, (float) $s->expected_card);
        $this->assertEquals(300, (float) $s->expected_upi);
        $this->assertEquals(400, (float) $s->expected_bank);
        $this->assertEquals(500, (float) $s->expected_cheque);
        $this->assertEquals(600, (float) $s->expected_other);
        $this->assertEquals($id, FeePayment::first()->cashier_shift_id);
    }

    public function test_payment_goes_to_my_shift_not_someone_elses()
    {
        $other = User::factory()->create();
        $theirs = $this->openShift($other);
        $mine = $this->openShift();

        $this->payOne('Cash', 700);

        $this->assertEquals(0, (float) DB::table('cashier_shifts')->find($theirs)->expected_cash);
        $this->assertEquals(700, (float) DB::table('cashier_shifts')->find($mine)->expected_cash);
    }

    public function test_without_my_shift_the_payment_is_not_counted_anywhere()
    {
        $theirs = $this->openShift(User::factory()->create());

        $this->payOne('Cash', 700);

        $this->assertEquals(0, (float) DB::table('cashier_shifts')->find($theirs)->expected_cash);
        $this->assertNull(FeePayment::first()->cashier_shift_id);
    }

    public function test_open_shift_once_per_cashier()
    {
        $this->post(route('fees.shifts.open'), ['opening_float' => 2000])->assertSessionHasNoErrors();
        $this->post(route('fees.shifts.open'), ['opening_float' => 500])->assertSessionHas('error');

        $this->assertSame(1, DB::table('cashier_shifts')->where('user_id', $this->me->id)->where('status', 'open')->count());
        $this->assertEquals(2000, (float) DB::table('cashier_shifts')->first()->opening_float);
    }

    public function test_close_shift_variance_includes_the_opening_float()
    {
        $id = $this->openShift(null, 2000);
        $this->payOne('Cash', 3000);

        $this->post(route('fees.shifts.close', $id), ['actual_cash' => 4900])->assertRedirect(route('fees.shifts.z-report', $id));

        $s = DB::table('cashier_shifts')->find($id);
        $this->assertSame('closed', $s->status);
        $this->assertEquals(-100, (float) $s->variance); // 2000 float + 3000 cash − 4900 counted
    }

    public function test_cannot_close_another_cashiers_shift()
    {
        $id = $this->openShift(User::factory()->create());

        $this->post(route('fees.shifts.close', $id), ['actual_cash' => 0])->assertSessionHas('error');
        $this->assertSame('open', DB::table('cashier_shifts')->find($id)->status);
    }

    public function test_z_report_shows_cheque_and_other()
    {
        $id = $this->openShift();
        $this->payOne('Cheque', 500);

        $this->get(route('fees.shifts.z-report', $id))->assertOk()->assertSee('Cheques Received')->assertSee('500.00');
    }

    // ------------------------------------------------------------- WhatsApp

    public function test_whatsapp_receipt_is_queued_not_sent()
    {
        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Fee' => 1000]);
        $alloc = $this->allocate($student, $masters[0]);

        $this->post(route('fees.collect.store'), [
            'student_id' => $student->id, 'send_whatsapp' => 1,
            'fees' => [['item_id' => $alloc->id, 'amount' => 1000]],
        ]);

        $this->assertDatabaseHas('fee_receipt_deliveries', ['status' => 'queued', 'message_id' => null]);
        $this->assertDatabaseMissing('fee_receipt_deliveries', ['status' => 'sent']);

        $this->postJson(route('fees.receipt.whatsapp', FeePayment::sole()->id))
            ->assertOk()
            ->assertJsonPath('status', 'queued');
    }

    public function test_whatsapp_without_a_phone_number_is_refused()
    {
        $student = $this->makeStudent();
        $student->guardian->update(['father_phone' => null, 'mother_phone' => null]);
        [, $masters] = $this->makeFeeGroup(['Fee' => 1000]);
        $alloc = $this->allocate($student, $masters[0]);
        $this->post(route('fees.collect.store'), [
            'student_id' => $student->id, 'send_whatsapp' => 1,
            'fees' => [['item_id' => $alloc->id, 'amount' => 1000]],
        ]);

        $this->assertDatabaseCount('fee_receipt_deliveries', 0);
        $this->postJson(route('fees.receipt.whatsapp', FeePayment::sole()->id))->assertStatus(422);
    }
}
