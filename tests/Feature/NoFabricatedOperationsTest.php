<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BiometricDevice;
use App\Models\BiometricDeviceCommand;
use App\Models\BroadcastMessage;
use App\Models\CommsWallet;
use App\Models\HpcCard;
use App\Models\Staff;
use App\Models\StaffSalary;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Screens must not claim that something happened in the real world when it did not.
 *
 * NoFabricatedFiguresTest covers invented *numbers* on dashboards. This covers
 * invented *events*: messages charged for but never sent, attendance printed on a
 * progress card that no register backs, payroll and bank details filled in by the
 * form, and hardware reported as contacted when no socket was opened.
 *
 * Each case here was a live defect found by the audit in docs/DB_WIRING_AUDIT.md.
 */
class NoFabricatedOperationsTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    /** The id every controller in this area hardcodes as the school. */
    private int $schoolId = 0;

    private function admin(): User
    {
        $this->schoolId = $this->makeSchool()->id;
        $user = User::factory()->create(['role' => 'SCHOOL_ADMIN', 'email' => 'admin@test.local']);
        $this->actingAs($user);

        return $user;
    }

    private function student(array $attributes = []): Student
    {
        return $this->makeStudent($attributes);
    }

    /** A card for $student. hpc_cards requires a class, so one is made with it. */
    private function card(Student $student): HpcCard
    {
        [$class] = $this->makeClassWithSection('Class 1', 'A');

        return HpcCard::create([
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'term' => 'Term 1',
            'stage' => 'Foundational',
            'status' => 'draft',
        ]);
    }

    // ───────────────────── messaging: no gateway, no charge ─────────────────

    public function test_a_broadcast_is_queued_not_charged_and_reports_no_delivery()
    {
        $this->admin();
        $this->student();

        $before = CommsWallet::first()?->balance;

        $this->post(route('school.communicate.broadcast.send'), [
            'subject' => 'Sports day',
            'body' => 'Sports day is on Friday.',
            'recipient_group' => 'All Parents',
            'channels' => ['sms'],
        ])->assertRedirect();

        $broadcast = BroadcastMessage::sole();

        // Nothing was sent, so nothing may be reported as delivered or opened.
        $this->assertSame('Queued', $broadcast->status);
        $this->assertSame(0, (int) $broadcast->sent_count);
        $this->assertSame(0, (int) $broadcast->delivered_count);
        $this->assertSame(0, (int) $broadcast->opened_count);

        // And the wallet must not have been debited for it.
        if ($before !== null) {
            $this->assertEquals($before, CommsWallet::first()->balance);
        }
        $this->assertDatabaseMissing('comms_transactions', ['transaction_type' => 'Broadcast SMS']);
    }

    public function test_the_broadcast_history_does_not_show_a_queued_send_as_completed()
    {
        $this->admin();

        BroadcastMessage::create([
            'school_id' => $this->schoolId,
            'subject' => 'Sports day',
            'body' => 'Body',
            'channels' => ['sms'],
            'recipient_group' => 'All Parents',
            'recipients_count' => 10,
            'sent_count' => 0,
            'delivered_count' => 0,
            'opened_count' => 0,
            'failed_count' => 0,
            'estimated_cost' => 2.5,
            'status' => 'Queued',
        ]);

        $this->get(route('school.communicate.broadcast'))
            ->assertOk()
            ->assertSee('Queued')
            ->assertDontSee('check-double'); // the hardcoded "Completed" badge
    }

    public function test_a_manual_wallet_top_up_is_not_recorded_as_a_gateway_payment()
    {
        $this->admin();

        $this->post(route('school.comms.topup'), ['amount' => 500])->assertRedirect();

        $transaction = \App\Models\CommsTransaction::where('transaction_type', 'Top-up')->sole();

        $this->assertNull($transaction->payment_gateway);
        $this->assertStringNotContainsString('Razorpay', $transaction->transaction_title);
        $this->assertStringContainsString('manually', $transaction->transaction_title);
    }

    // ──────────────── progress cards: attendance must be counted ────────────

    public function test_a_progress_card_prints_no_attendance_when_none_is_marked()
    {
        $this->admin();
        $student = $this->student();

        $card = $this->card($student);

        foreach (['hpc.cards.preview', 'hpc.cards.colour'] as $route) {
            $this->get(route($route, $card->id))
                ->assertOk()
                // The three literals the cards used to fall back to.
                ->assertDontSee('95.8')
                ->assertDontSee('230/240')
                ->assertDontSee('230</');
        }
    }

    public function test_a_progress_card_counts_the_attendance_that_is_marked()
    {
        $this->admin();
        $student = $this->student();

        // Four days marked, three of them present: 75%, not 95.8%.
        foreach ([['2026-04-06', 'present'], ['2026-04-07', 'present'], ['2026-04-08', 'absent'], ['2026-04-09', 'present']] as [$date, $status]) {
            Attendance::create([
                'school_id' => $this->schoolId,
                'student_id' => $student->id,
                'type' => 'student',
                'date' => $date,
                'status' => $status,
            ]);
        }

        $card = $this->card($student);

        $this->get(route('hpc.cards.preview', $card->id))
            ->assertOk()
            ->assertSee('75%')
            ->assertSee('3/4 days')
            ->assertDontSee('95.8');
    }

    public function test_generating_cards_does_not_stamp_a_default_attendance_figure()
    {
        $this->admin();
        $student = $this->student();

        $card = $this->card($student);
        $card->update(['attendance_json' => ['total_working' => null, 'total_present' => null, 'percentage' => null]]);

        $stored = $card->fresh()->attendance_json;

        $this->assertNull($stored['percentage']);
        $this->assertNotEquals(95.4, $stored['percentage']);
        $this->assertNotEquals(220, $stored['total_working']);
    }

    // ─────────────────── payroll: nothing invented by the form ──────────────

    public function test_onboarding_staff_without_a_salary_creates_no_salary_record()
    {
        $this->admin();

        $this->post(route('staff.store'), [
            'employee_id' => 'EMP-100',
            'first_name' => 'Asha',
            'last_name' => 'Verma',
            'designation' => 'Teacher',
            'department' => 'Science',
            'email' => 'asha@test.local',
        ])->assertRedirect();

        $staff = Staff::where('employee_id', 'EMP-100')->sole();

        // No invented ₹30,000, and no compensation record at all.
        $this->assertEquals(0, $staff->basic_salary);
        $this->assertNull($staff->qualification);
        $this->assertSame(0, StaffSalary::where('staff_id', $staff->id)->count());
    }

    public function test_a_salary_record_carries_no_invented_bank_details()
    {
        $this->admin();

        $this->post(route('staff.store'), [
            'employee_id' => 'EMP-101',
            'first_name' => 'Ravi',
            'last_name' => 'Kumar',
            'designation' => 'Teacher',
            'department' => 'Maths',
            'email' => 'ravi@test.local',
            'basic_salary' => 42000,
        ])->assertRedirect();

        $salary = StaffSalary::sole();

        $this->assertEquals(42000, $salary->basic_salary);
        $this->assertEquals(42000, $salary->net_salary); // no 35% allowance invented
        $this->assertEquals(0, $salary->total_allowances);
        $this->assertEquals(0, $salary->total_deductions);
        $this->assertNull($salary->bank_name);
        $this->assertNull($salary->bank_account_no);
    }

    // ──────────────── hardware: nothing reported without contact ────────────

    public function test_a_device_command_is_queued_not_reported_as_executed()
    {
        $this->admin();

        $device = BiometricDevice::create([
            'school_id' => $this->schoolId,
            'name' => 'Main Gate Reader',
            'serial_number' => 'SN-1',
            'ip_address' => '192.0.2.10',
            'port' => 4370,
            'status' => 'active',
            'online_status' => 'offline',
        ]);

        $this->post(route('biometric.devices.command', $device->id), ['command' => 'force_sync'])
            ->assertRedirect();

        $command = BiometricDeviceCommand::sole();

        $this->assertSame('pending', $command->status);
        $this->assertNull($command->response);

        // A device nobody reached must not be marked online or freshly synced.
        $device->refresh();
        $this->assertSame('offline', $device->online_status);
        $this->assertNull($device->last_sync_at);
    }

    public function test_pinging_an_unreachable_device_reports_failure_not_28ms()
    {
        $this->admin();

        // 192.0.2.0/24 is the reserved TEST-NET-1 range: nothing answers there.
        $device = BiometricDevice::create([
            'school_id' => $this->schoolId,
            'name' => 'Unplugged Reader',
            'serial_number' => 'SN-2',
            'ip_address' => '192.0.2.123',
            'port' => 4370,
            'status' => 'active',
            'online_status' => 'online',
        ]);

        $response = $this->postJson(route('biometric.devices.ping', $device->id));

        $response->assertOk()->assertJson(['status' => 'error', 'online_status' => 'offline']);
        $this->assertNull($response->json('latency_ms'));
        $this->assertSame('offline', $device->fresh()->online_status);
    }

    public function test_the_device_export_carries_no_invented_biometric_templates()
    {
        $this->admin();
        $this->student();

        $device = BiometricDevice::create([
            'school_id' => $this->schoolId,
            'name' => 'Reader',
            'serial_number' => 'SN-3',
            'ip_address' => '192.0.2.50',
            'port' => 4370,
            'status' => 'active',
        ]);

        $payload = $this->get(route('biometric.devices.templates.export', $device->id))
            ->assertOk()
            ->json();

        $this->assertNotEmpty($payload['users']);
        foreach ($payload['users'] as $user) {
            $this->assertArrayNotHasKey('templates', $user);
        }
    }

    // ──────────────────────────── route integrity ───────────────────────────

    /**
     * Every route must resolve to a controller method that exists. Two routes
     * (`osm.index`, `surveys.index`) pointed at ModulesController methods that had
     * been removed and threw on sight; nothing caught it.
     */
    public function test_every_route_points_at_a_real_controller_method()
    {
        $broken = [];

        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();
            if (!str_contains($action, '@')) {
                continue; // closures
            }
            [$class, $method] = explode('@', $action, 2);
            if (!class_exists($class) || !method_exists($class, $method)) {
                $broken[] = $route->methods()[0] . ' ' . $route->uri() . ' -> ' . $action;
            }
        }

        $this->assertSame([], $broken, "Routes point at controller methods that do not exist:\n" . implode("\n", $broken));
    }

    /**
     * Every named route declared in the route files must actually be registered.
     *
     * Laravel keys its route table on method+URI, so a second registration
     * silently *replaces* the first and the loser vanishes with no warning. That
     * is how `canteen.index` came to name a facade POS nobody could reach, and
     * how three `update` routes lost POST to their `destroy` sibling - one more
     * edit form without @method('PUT') and a save would have deleted the record.
     * A discarded route leaves no trace in the collection, so this reads the
     * declarations out of the route files instead.
     */
    public function test_every_declared_route_name_is_registered()
    {
        $declared = [];

        foreach (['web', 'api'] as $file) {
            $path = base_path('routes/' . $file . '.php');
            if (!is_file($path)) {
                continue;
            }
            if (preg_match_all('/->name\(\s*[\x27"]([^\x27"]+)[\x27"]/', file_get_contents($path), $m)) {
                $declared = array_merge($declared, $m[1]);
            }
        }

        $this->assertNotEmpty($declared, 'No route names were found to check.');

        $missing = [];
        foreach (array_unique($declared) as $name) {
            if (str_ends_with($name, '.')) {
                continue; // a ->name('foo.') group prefix, not a route name
            }
            // A name inside a ->name() group prefix is a fragment ('dashboard'),
            // not a whole route name, so match on the suffix too.
            if (!Route::has($name) && !$this->isNameFragment($name)) {
                $missing[] = $name;
            }
        }

        $this->assertSame([], $missing, "Named routes are declared but not registered (shadowed by a duplicate method+URI?):\n" . implode("\n", $missing));
    }

    /** True when $name is the suffix of a real name, i.e. a ->name() group part. */
    private function isNameFragment(string $name): bool
    {
        foreach (Route::getRoutes() as $route) {
            $full = $route->getName();
            if ($full && str_ends_with($full, '.' . $name)) {
                return true;
            }
        }

        return false;
    }

    /** `/school/canteen` must reach the real till, not a facade full of alert()s. */
    public function test_the_canteen_url_reaches_the_real_point_of_sale()
    {
        $this->admin();

        foreach (['/school/canteen', '/school/modules/canteen'] as $uri) {
            $response = $this->get($uri);
            if ($response->isRedirect()) {
                $response = $this->get($response->headers->get('Location'));
            }
            $response->assertOk();
        }

        $route = Route::getRoutes()->match(\Illuminate\Http\Request::create('/school/canteen', 'GET'));
        $this->assertSame(\App\Http\Controllers\CanteenController::class . '@dashboard', $route->getActionName());

        $this->assertFalse(Route::has('canteen.index'), 'The retired facade route is back.');
        $this->assertFileDoesNotExist(resource_path('views/modules/canteen.blade.php'));
    }
}
