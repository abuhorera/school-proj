<?php

namespace Tests\Feature\Phase5;

use App\Models\Course;
use App\Models\CourseCoupon;
use App\Models\CourseEnrolment;
use App\Models\CourseOrder;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * D2: course orders charge the course price (less a valid coupon); refunds happen
 * once and take course access away.
 */
class CourseOrderTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private Course $course;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
        $this->student = $this->makeStudent();
        $this->course = Course::create(['title' => 'Python 101', 'pricing_type' => 'paid', 'price' => 500, 'access_days' => 90]);
    }

    private function coupon(array $attrs = []): CourseCoupon
    {
        return CourseCoupon::create(array_merge([
            'code' => 'SAVE20', 'type' => 'percent', 'value' => 20, 'course_ids' => [],
            'max_uses' => 10, 'per_learner_limit' => 1, 'min_amount' => 0, 'is_active' => true,
        ], $attrs));
    }

    private function order(float $amount, ?string $coupon = null, ?Student $student = null)
    {
        return $this->post(route('courses.orders.store'), array_filter([
            'course_id' => $this->course->id,
            'learner_id' => ($student ?? $this->student)->id,
            'amount' => $amount,
            'pay_mode' => 'cash',
            'coupon' => $coupon,
        ], fn ($v) => $v !== null));
    }

    public function test_order_at_course_price_enrols_the_learner()
    {
        $this->order(500)->assertSessionHasNoErrors()->assertRedirect(route('courses.orders'));

        $order = CourseOrder::sole();
        $this->assertEquals(500, (float) $order->amount);
        $this->assertSame('CO-' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT), $order->order_no);
        $this->assertDatabaseHas('course_enrolments', ['course_id' => $this->course->id, 'user_id' => $this->student->id, 'enrolled_how' => 'bought']);
    }

    public function test_amount_must_match_the_price()
    {
        $this->order(1)->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('course_orders', 0);
        $this->assertDatabaseCount('course_enrolments', 0);
    }

    public function test_valid_coupon_reduces_the_price_and_is_counted()
    {
        $c = $this->coupon();

        $this->order(400, 'save20')->assertSessionHasNoErrors();

        $order = CourseOrder::sole();
        $this->assertEquals(100, (float) $order->discount_amount);
        $this->assertEquals($c->id, $order->coupon_id);
        $this->assertSame(1, (int) $c->fresh()->times_used);
    }

    public function test_coupon_rules()
    {
        $this->coupon(['code' => 'OFF', 'is_active' => false]);
        $this->coupon(['code' => 'OLD', 'ends_at' => now()->subDay()->toDateString()]);
        $this->coupon(['code' => 'FULL', 'max_uses' => 1, 'times_used' => 1]);
        $this->coupon(['code' => 'OTHER', 'course_ids' => [999]]);
        $this->coupon(['code' => 'BIG', 'min_amount' => 1000]);

        foreach (['NOPE', 'OFF', 'OLD', 'FULL', 'OTHER', 'BIG'] as $code) {
            $this->order(400, $code)->assertSessionHasErrors('amount');
        }
        $this->assertDatabaseCount('course_orders', 0);
    }

    public function test_coupon_once_per_learner()
    {
        $this->coupon(['per_learner_limit' => 1]);
        $this->order(400, 'SAVE20')->assertSessionHasNoErrors();

        // Same learner, same coupon, another course: refused.
        $other = Course::create(['title' => 'Maths', 'pricing_type' => 'paid', 'price' => 500]);
        $this->post(route('courses.orders.store'), [
            'course_id' => $other->id, 'learner_id' => $this->student->id, 'amount' => 400, 'pay_mode' => 'cash', 'coupon' => 'SAVE20',
        ])->assertSessionHasErrors('amount');

        // A refunded purchase does not use up the learner's allowance.
        $this->post(route('courses.orders.refund', CourseOrder::sole()->id));
        $this->order(400, 'SAVE20')->assertSessionHasNoErrors();
    }

    public function test_flat_coupon_never_goes_below_zero()
    {
        $this->coupon(['code' => 'FREE', 'type' => 'flat', 'value' => 900]);

        $this->order(0, 'FREE')->assertSessionHasNoErrors();
        $this->assertEquals(0, (float) CourseOrder::sole()->amount);
    }

    public function test_cannot_buy_the_same_course_twice()
    {
        $this->order(500);
        $this->order(500)->assertSessionHasErrors('amount');

        $this->assertSame(1, CourseOrder::count());
    }

    public function test_refund_once_and_access_is_removed()
    {
        $this->order(500);
        $order = CourseOrder::sole();

        $this->post(route('courses.orders.refund', $order->id), ['reason' => 'Changed mind'])->assertSessionHas('success');
        $this->post(route('courses.orders.refund', $order->id))->assertSessionHas('error');

        $this->assertSame('refunded', $order->fresh()->status);
        $this->assertEquals(500, (float) $order->fresh()->refund_amount);
        $this->assertSame('cancelled', CourseEnrolment::sole()->status);
    }

    public function test_buying_again_after_refund_restores_access()
    {
        $this->order(500);
        $this->post(route('courses.orders.refund', CourseOrder::sole()->id));

        $this->order(500)->assertSessionHasNoErrors();

        $this->assertSame('on_track', CourseEnrolment::sole()->status);
    }

    public function test_coupon_creation_rules()
    {
        $this->post(route('courses.coupons.store'), ['code' => 'TOO', 'type' => 'percent', 'value' => 150])->assertSessionHasErrors('value');
        $this->post(route('courses.coupons.store'), ['code' => 'OK10', 'type' => 'percent', 'value' => 10])->assertSessionHasNoErrors();
        $this->post(route('courses.coupons.store'), ['code' => 'ok10', 'type' => 'flat', 'value' => 10])->assertSessionHasErrors('code');

        $this->assertSame(1, CourseCoupon::count());
    }
}
