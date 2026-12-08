<?php

namespace Tests\Feature;

use App\Models\CanteenTopup;
use App\Models\CanteenWallet;
use App\Models\FeeConcessionRequest;
use App\Models\FeeDiscount;
use App\Models\FeeGroup;
use App\Models\FeeHead;
use App\Models\FeeMaster;
use App\Models\FeeType;
use App\Models\GatePass;
use App\Models\Guardian;
use App\Models\OnlineExam;
use App\Models\PrivacyConsent;
use App\Models\PtmAttendance;
use App\Models\PtmMeeting;
use App\Models\Staff;
use App\Models\StudentFeeAllocation;
use App\Models\StudyHomework;
use App\Models\Subject;
use App\Models\TeacherDailyReport;
use App\Models\TeacherDailyReportEntry;
use App\Models\TransportBoardingLog;
use App\Models\TransportRoute;
use App\Models\TransportRouteStop;
use App\Models\TransportStudentAssignment;
use App\Models\TransportVehicle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class ParentPortalTest extends TestCase
{
    use RefreshDatabase;
    use BuildsFeeFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('');
    }

    private function createParentWithChild(array $guardianAttrs = [], array $studentAttrs = [], array $userAttrs = [], string $password = 'Parent@123'): array
    {
        $school = $this->makeSchool();
        [$class, $section] = $this->makeClassWithSection();

        $parent = User::factory()->create(array_merge([
            'name' => 'Rajesh Verma',
            'email' => 'rajesh.' . uniqid() . '@parent.local',
            'role' => 'PARENT',
            'school_id' => $school->id,
            'password' => Hash::make($password),
            'must_change_password' => false,
            'is_active' => true,
        ], $userAttrs));

        $student = $this->makeStudent(array_merge([
            'first_name' => 'Rohan',
            'last_name' => 'Verma',
            'admission_no' => 'ADM-P-' . rand(100, 999),
        ], $studentAttrs), $class, $section);

        $guardian = Guardian::where('student_id', $student->id)->firstOrFail();
        $guardian->update(array_merge([
            'father_name' => 'Rajesh Verma',
            'father_phone' => '9876543210',
            'parent_email' => $parent->email,
            'parent_account_id' => $parent->id,
        ], $guardianAttrs));

        return [$parent, $student->fresh(['guardian', 'latestEnrollment']), $guardian->fresh(), $school, $class, $section];
    }

    public function test_login_page_renders_dedicated_parent_panel_dialog()
    {
        $this->makeSchool();

        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Parent / Guardian Panel', false);
        $response->assertSee('id="parent-login-dialog"', false);
        $response->assertSee('name="panel" value="parent"', false);
        $response->assertSee('id="parent-login"', false);
    }

    public function test_parent_can_sign_in_with_mobile_email_and_admission_number()
    {
        [$parent, $student] = $this->createParentWithChild(['father_phone' => '9811223344'], ['admission_no' => 'ADM-PAR-01']);

        // 1. Mobile number
        $this->post('/login', [
            'panel' => 'parent',
            'login' => '9811223344',
            'password' => 'Parent@123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($parent);
        $this->post('/logout');

        // 2. Email
        $this->post('/login', [
            'panel' => 'parent',
            'login' => $parent->email,
            'password' => 'Parent@123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($parent);
        $this->post('/logout');

        // 3. Linked child admission number
        $this->post('/login', [
            'panel' => 'parent',
            'login' => 'ADM-PAR-01',
            'password' => 'Parent@123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($parent);
    }

    public function test_parent_panel_rejects_student_staff_and_suspended_accounts()
    {
        $school = $this->makeSchool();
        $studentUser = User::factory()->create([
            'email' => 'stu.only@test.local',
            'role' => 'STUDENT',
            'school_id' => $school->id,
            'password' => Hash::make('Pass@123'),
        ]);

        $this->from('/login')->post('/login', [
            'panel' => 'parent',
            'login' => $studentUser->email,
            'password' => 'Pass@123',
        ])->assertRedirect('/login')->assertSessionHasErrors('login');
        $this->assertGuest();

        [$suspendedParent] = $this->createParentWithChild(
            ['father_phone' => '9900112233'],
            [],
            ['is_active' => false]
        );

        $this->post('/login', [
            'panel' => 'parent',
            'login' => '9900112233',
            'password' => 'Parent@123',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_admin_can_provision_single_and_bulk_parent_accounts_with_sibling_sync()
    {
        $school = $this->makeSchool();
        $admin = User::factory()->create(['role' => 'SCHOOL_ADMIN', 'school_id' => $school->id]);
        [$class, $section] = $this->makeClassWithSection();

        $s1 = $this->makeStudent(['first_name' => 'Diya', 'admission_no' => 'ADM-SIB-1'], $class, $section);
        $s2 = $this->makeStudent(['first_name' => 'Aryan', 'admission_no' => 'ADM-SIB-2'], $class, $section);

        $g1 = Guardian::where('student_id', $s1->id)->firstOrFail();
        $g2 = Guardian::where('student_id', $s2->id)->firstOrFail();
        $g1->update(['father_name' => 'Suresh Nair', 'father_phone' => '9822334455', 'parent_email' => 'suresh.nair@parent.local', 'parent_account_id' => null]);
        $g2->update(['father_name' => 'Suresh Nair', 'father_phone' => '9822334455', 'parent_email' => 'suresh.nair@parent.local', 'parent_account_id' => null]);

        // Provision single guardian -> syncs sibling automatically
        $this->actingAs($admin)->post(route('students.parent-account.provision', $g1->id))
            ->assertRedirect();

        $g1->refresh();
        $g2->refresh();
        $this->assertNotNull($g1->parent_account_id);
        $this->assertSame($g1->parent_account_id, $g2->parent_account_id);

        $parentUser = User::findOrFail($g1->parent_account_id);
        $this->assertSame('PARENT', $parentUser->role_key);
        $this->assertCount(2, $parentUser->linkedStudents());

        // Add another unprovisioned guardian and run bulk CSV export
        $s3 = $this->makeStudent(['first_name' => 'Meera', 'admission_no' => 'ADM-SIB-3'], $class, $section);
        $g3 = Guardian::where('student_id', $s3->id)->firstOrFail();
        $g3->update(['father_name' => 'Kavita Rao', 'father_phone' => '9711223344', 'parent_email' => null, 'parent_account_id' => null]);

        $bulkRes = $this->actingAs($admin)->post(route('students.parent-account.bulk'), ['download_csv' => 1]);
        $bulkRes->assertOk();
        $this->assertStringContainsString('Kavita Rao', $bulkRes->getContent());
        $this->assertNotNull($g3->fresh()->parent_account_id);
    }

    public function test_student_only_actions_are_blocked_for_parents_and_parent_actions_for_students()
    {
        Storage::fake('public');
        [$parent, $student, $guardian, $school, $class, $section] = $this->createParentWithChild();

        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Science', 'code' => 'SCI-1']);
        $hw = StudyHomework::create([
            'school_id' => $school->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'title' => 'Lab Worksheet',
            'due_date' => now()->addDays(2)->toDateString(),
        ]);

        $exam = OnlineExam::create([
            'school_id' => $school->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'title' => 'Unit Quiz',
            'duration' => 30,
            'total_marks' => 10,
            'passing_percentage' => 40,
            'status' => 'published',
        ]);

        // Parent cannot submit homework or attempt online exam
        $this->actingAs($parent)->post(route('portal.homework.submit', $hw->id), [
            'student_id' => $student->id,
            'file' => UploadedFile::fake()->create('work.pdf', 50, 'application/pdf'),
        ])->assertForbidden();

        $this->actingAs($parent)->get(route('portal.online-exams.take', ['id' => $exam->id, 'student_id' => $student->id]))
            ->assertForbidden();

        $this->actingAs($parent)->post(route('portal.online-exams.submit', $exam->id), [
            'student_id' => $student->id,
            'answers' => [],
        ])->assertForbidden();

        // Student cannot call parent-only actions
        $studentUser = User::factory()->create([
            'email' => 'rohan@student.local',
            'role' => 'STUDENT',
            'school_id' => $school->id,
            'must_change_password' => false,
        ]);
        $student->update(['user_id' => $studentUser->id, 'student_email' => $studentUser->email]);

        $this->actingAs($studentUser)->get(route('portal.parent.gate-passes'))->assertForbidden();
        $this->actingAs($studentUser)->post(route('portal.parent.gate-passes.store'), [
            'student_id' => $student->id,
            'escort_name' => 'Self',
            'escort_relation' => 'Father',
            'escort_phone' => '9876543210',
            'purpose' => 'Early Pickup',
            'reason_text' => 'Leaving early',
        ])->assertForbidden();
    }

    public function test_parent_can_view_transport_and_boarding_logs_and_daily_reports()
    {
        [$parent, $student, $guardian, $school, $class, $section] = $this->createParentWithChild();

        $vehicle = TransportVehicle::create([
            'vehicle_no' => 'DL-01-BUS-77',
            'vehicle_model' => 'Starbus',
            'seating_capacity' => 40,
            'driver_name' => 'Manoj Kumar',
            'driver_phone' => '9988776655',
            'status' => 'Active',
        ]);

        $route = TransportRoute::create([
            'route_title' => 'North Sector Express',
            'name' => 'North Sector Express',
            'vehicle_id' => $vehicle->id,
            'start_point' => 'Sector 14',
            'end_point' => 'School Campus',
            'is_active' => true,
        ]);

        $stop = TransportRouteStop::create([
            'transport_route_id' => $route->id,
            'name' => 'Metro Gate 2',
            'pickup_time' => '07:25 AM',
            'drop_time' => '02:30 PM',
            'order_sequence' => 1,
        ]);

        TransportStudentAssignment::create([
            'student_id' => $student->id,
            'transport_route_id' => $route->id,
            'transport_route_stop_id' => $stop->id,
            'start_date' => now()->toDateString(),
            'status' => 'Active',
        ]);

        TransportBoardingLog::create([
            'transport_route_id' => $route->id,
            'transport_vehicle_id' => $vehicle->id,
            'student_id' => $student->id,
            'transport_route_stop_id' => $stop->id,
            'trip_type' => 'Pickup',
            'date' => now()->toDateString(),
            'time' => '07:27 AM',
            'status' => 'Boarded',
            'marked_by' => 'Bus Attendant',
        ]);

        $this->actingAs($parent)->get(route('portal.parent.transport'))
            ->assertOk()
            ->assertSee('North Sector Express')
            ->assertSee('DL-01-BUS-77')
            ->assertSee('Metro Gate 2')
            ->assertSee('Boarded');

        // Approved Teacher Daily Report
        $staff = Staff::create([
            'school_id' => $school->id,
            'employee_id' => 'EMP-T-1',
            'first_name' => 'Anita',
            'last_name' => 'Desai',
            'email' => 'anita@school.test',
            'designation' => 'Teacher',
            'status' => 'active',
        ]);
        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Mathematics', 'code' => 'MATH-5']);
        $report = TeacherDailyReport::create([
            'school_id' => $school->id,
            'staff_id' => $staff->id,
            'report_date' => now()->toDateString(),
            'status' => TeacherDailyReport::STATUS_APPROVED,
            'day_summary' => 'Covered fractions revision.',
        ]);
        TeacherDailyReportEntry::create([
            'teacher_daily_report_id' => $report->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'period_label' => 'Period 1',
            'topic_taught' => 'Equivalent Fractions',
            'homework_assigned' => 'Solve Ex 4.2',
            'sort_order' => 1,
        ]);

        $this->actingAs($parent)->get(route('portal.parent.daily-reports'))
            ->assertOk()
            ->assertSee('Equivalent Fractions')
            ->assertSee('Solve Ex 4.2');
    }

    public function test_parent_can_request_gate_pass_and_is_blocked_for_other_students()
    {
        [$parent, $student] = $this->createParentWithChild();
        [$otherParent, $otherStudent] = $this->createParentWithChild(['father_phone' => '9111222333'], ['admission_no' => 'ADM-OTHER-9']);

        $this->actingAs($parent)->post(route('portal.parent.gate-passes.store'), [
            'student_id' => $student->id,
            'escort_name' => 'Rajesh Verma',
            'escort_relation' => 'Father',
            'escort_phone' => '9876543210',
            'escort_id_proof' => 'Aadhaar 4455',
            'purpose' => 'Medical Appointment',
            'reason_text' => 'Dental checkup at 1 PM',
        ])->assertRedirect(route('portal.parent.gate-passes', ['student_id' => $student->id]));

        $this->assertDatabaseHas('gate_passes', [
            'student_id' => $student->id,
            'escort_name' => 'Rajesh Verma',
            'purpose' => 'Medical Appointment',
            'status' => 'requested',
        ]);

        $this->actingAs($parent)->get(route('portal.parent.gate-passes'))
            ->assertOk()
            ->assertSee('Medical Appointment');

        // Cannot submit gate pass for another family's child
        $this->actingAs($parent)->post(route('portal.parent.gate-passes.store'), [
            'student_id' => $otherStudent->id,
            'escort_name' => 'Intruder',
            'escort_relation' => 'Father',
            'escort_phone' => '9000000000',
            'purpose' => 'Early Pickup',
            'reason_text' => 'Unauthorized',
        ])->assertForbidden();
    }

    public function test_parent_can_manage_consents_fee_concessions_canteen_topup_and_ptm_rsvp()
    {
        [$parent, $student, $guardian, $school, $class, $section] = $this->createParentWithChild();

        // 1. DPDP Consents
        $this->actingAs($parent)->get(route('portal.parent.consents'))
            ->assertOk()
            ->assertSee('Photography, Media & Publication');

        $this->actingAs($parent)->post(route('portal.parent.consents.update'), [
            'student_id' => $student->id,
            'purpose_code' => PrivacyConsent::PURPOSE_MEDIA,
            'status' => PrivacyConsent::STATUS_GRANTED,
        ])->assertRedirect(route('portal.parent.consents', ['student_id' => $student->id]));

        $this->assertDatabaseHas('privacy_consents', [
            'student_id' => $student->id,
            'purpose_code' => PrivacyConsent::PURPOSE_MEDIA,
            'status' => PrivacyConsent::STATUS_GRANTED,
        ]);

        // 2. Fee Concession Request (must stay pending for admin/accountant approval)
        [, $masters] = $this->makeFeeGroup(['Term 1 Tuition' => 5000]);
        $this->allocate($student, $masters->first());
        $discount = FeeDiscount::create([
            'school_id' => $school->id,
            'name' => 'Sibling Concession',
            'code' => 'SIB10',
            'type' => 'percentage',
            'amount' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($parent)->post(route('portal.parent.concession.store'), [
            'student_id' => $student->id,
            'fee_discount_id' => $discount->id,
            'reason' => 'Second child enrolled in Grade 2',
        ])->assertRedirect(route('portal.fees', ['student_id' => $student->id]));

        $this->assertDatabaseHas('fee_concession_requests', [
            'student_id' => $student->id,
            'fee_discount_id' => $discount->id,
            'status' => FeeConcessionRequest::PENDING,
            'amount' => 500.00,
        ]);

        // 3. Canteen Top-up Order (pending until confirmed)
        $wallet = CanteenWallet::create([
            'wallet_no' => 'CW-PAR-1',
            'holder_type' => 'student',
            'holder_id' => $student->id,
            'balance' => 150,
            'daily_limit' => 200,
            'status' => 'active',
        ]);

        $this->actingAs($parent)->post(route('portal.parent.canteen.topup'), [
            'student_id' => $student->id,
            'amount' => 500,
            'method' => 'upi',
        ])->assertRedirect(route('portal.campus', ['student_id' => $student->id]));

        $this->assertDatabaseHas('canteen_topups', [
            'wallet_id' => $wallet->id,
            'amount' => 500.00,
            'status' => 'pending',
        ]);
        // Balance must not be fabricated before payment confirmation
        $this->assertEquals(150, (float) $wallet->fresh()->balance);

        // 4. PTM RSVP
        $ptm = PtmMeeting::create([
            'school_id' => $school->id,
            'title' => 'Term 1 PTM',
            'meeting_date' => now()->addDays(5)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '13:00',
            'mode' => 'In-Person',
            'class_id' => $class->id,
        ]);

        $this->actingAs($parent)->post(route('portal.parent.ptm.rsvp', $ptm->id), [
            'student_id' => $student->id,
            'attendance_status' => 'Confirmed',
            'slot_time' => '10:30 AM',
        ])->assertRedirect(route('portal.engagement', ['student_id' => $student->id]));

        $this->assertDatabaseHas('ptm_attendances', [
            'ptm_meeting_id' => $ptm->id,
            'student_id' => $student->id,
            'attendance_status' => 'Confirmed',
            'slot_time' => '10:30 AM',
        ]);
    }

    public function test_admin_can_manually_add_update_suspend_and_sync_parent_credentials()
    {
        $school = $this->makeSchool();
        $admin = User::factory()->create(['role' => 'SCHOOL_ADMIN', 'school_id' => $school->id]);
        [$class, $section] = $this->makeClassWithSection();

        $student = $this->makeStudent(['admission_no' => 'ADM-CRED-1'], $class, $section);
        $guardian = Guardian::where('student_id', $student->id)->firstOrFail();

        // Admin views render credential management controls
        $this->actingAs($admin)->get(route('students.parents'))
            ->assertOk()
            ->assertSee('Add Credentials');
        $this->actingAs($admin)->get(route('students.show', $student->id))
            ->assertOk()
            ->assertSee('Create Parent Login');

        // 1. Manually add custom email + password without forced reset
        $this->actingAs($admin)->post(route('students.parent-account.provision', $guardian->id), [
            'manage_form' => 1,
            'email' => 'custom.parent@example.com',
            'password' => 'CustomPass@99',
            'must_change_password' => 0,
            'is_active' => 1,
        ])->assertRedirect();

        $guardian->refresh();
        $parentUser = User::findOrFail($guardian->parent_account_id);
        $this->assertSame('custom.parent@example.com', $parentUser->email);
        $this->assertSame('custom.parent@example.com', $guardian->parent_email);
        $this->assertFalse((bool) $parentUser->must_change_password);
        $this->assertTrue(Hash::check('CustomPass@99', $parentUser->password));

        // 2. Update email only (blank password keeps existing password)
        $this->actingAs($admin)->post(route('students.parent-account.provision', $guardian->id), [
            'manage_form' => 1,
            'email' => 'updated.parent@example.com',
            'password' => '',
            'must_change_password' => 0,
            'is_active' => 1,
        ])->assertRedirect();

        $parentUser->refresh();
        $this->assertSame('updated.parent@example.com', $parentUser->email);
        $this->assertSame('updated.parent@example.com', $guardian->fresh()->parent_email);
        $this->assertTrue(Hash::check('CustomPass@99', $parentUser->password));

        // 3. Reject conflicting email owned by another user
        User::factory()->create(['email' => 'taken@example.com', 'role' => 'TEACHER']);
        $this->actingAs($admin)->post(route('students.parent-account.provision', $guardian->id), [
            'manage_form' => 1,
            'email' => 'taken@example.com',
        ])->assertSessionHasErrors('email');

        // 4. Toggle suspend/activate status
        $this->actingAs($admin)->post(route('students.parent-account.toggle-status', $guardian->id))
            ->assertRedirect();
        $this->assertFalse((bool) $parentUser->fresh()->is_active);

        $this->actingAs($admin)->post(route('students.parent-account.toggle-status', $guardian->id))
            ->assertRedirect();
        $this->assertTrue((bool) $parentUser->fresh()->is_active);
    }

    public function test_non_admin_staff_cannot_provision_or_suspend_parent_credentials()
    {
        [$parent, $student, $guardian] = $this->createParentWithChild();

        foreach (['TEACHER', 'ACCOUNTANT', 'CASHIER'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->post(route('students.parent-account.provision', $guardian->id), [
                'email' => 'hack@example.com',
            ])->assertForbidden();
            $this->actingAs($user)->post(route('students.parent-account.toggle-status', $guardian->id))
                ->assertForbidden();
        }
    }

    public function test_front_office_can_approve_parent_gate_pass_and_cashier_can_confirm_pending_canteen_topup()
    {
        [$parent, $student, $guardian, $school] = $this->createParentWithChild();
        $admin = User::factory()->create(['role' => 'SCHOOL_ADMIN', 'school_id' => $school->id]);
        $cashier = User::factory()->create(['role' => 'CASHIER', 'school_id' => $school->id]);

        // Parent submits gate pass request
        $this->actingAs($parent)->post(route('portal.parent.gate-passes.store'), [
            'student_id' => $student->id,
            'escort_name' => 'Rajesh Verma',
            'escort_relation' => 'Father',
            'escort_phone' => '9876543210',
            'purpose' => 'Early Pickup',
            'reason_text' => 'Family travel',
        ])->assertRedirect();

        $gp = GatePass::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('requested', $gp->status);

        // Front office sees Parent Requests tab and approves
        $this->actingAs($admin)->get(route('front-office.gate-passes', ['status' => 'requested']))
            ->assertOk()
            ->assertSee($gp->pass_number)
            ->assertSee('Approve');

        $this->actingAs($admin)->post(route('front-office.gate-passes.status', $gp->id), [
            'status' => 'approved',
        ])->assertRedirect();
        $this->assertSame('approved', $gp->fresh()->status);

        // Parent requests canteen wallet top-up (pending)
        $wallet = CanteenWallet::create([
            'wallet_no' => 'CW-FLOW-1',
            'holder_type' => 'student',
            'holder_id' => $student->id,
            'balance' => 100,
            'daily_limit' => 200,
            'status' => 'active',
        ]);

        $this->actingAs($parent)->post(route('portal.parent.canteen.topup'), [
            'student_id' => $student->id,
            'amount' => 400,
            'method' => 'upi',
        ])->assertRedirect();

        $topup = CanteenTopup::where('wallet_id', $wallet->id)->firstOrFail();
        $this->assertSame('pending', $topup->status);
        $this->assertEquals(100, (float) $wallet->fresh()->balance);

        // Pending top-up must NOT inflate confirmed today's total
        $topupsRes = $this->actingAs($cashier)->get(route('canteen.topups'))->assertOk();
        $this->assertEquals(0.0, (float) $topupsRes->viewData('stats')['total_today']);
        $this->assertSame(1, (int) $topupsRes->viewData('stats')['pending_count']);

        // Cashier confirms top-up -> wallet credited once
        $this->actingAs($cashier)->post(route('canteen.topups.confirm', $topup->id), [
            'gateway_ref' => 'UPI-998877',
        ])->assertRedirect();

        $this->assertSame('success', $topup->fresh()->status);
        $this->assertEquals(500.0, (float) $wallet->fresh()->balance);
    }

    public function test_shared_mobile_number_across_two_families_authenticates_matching_parent_password()
    {
        [$parent1] = $this->createParentWithChild(['father_phone' => '9999888877'], ['admission_no' => 'ADM-FAM-1'], ['email' => 'fam1@parent.local'], 'PassOne@123');
        [$parent2] = $this->createParentWithChild(['father_phone' => '9999888877'], ['admission_no' => 'ADM-FAM-2'], ['email' => 'fam2@parent.local'], 'PassTwo@123');

        $this->post('/login', [
            'panel' => 'parent',
            'login' => '9999888877',
            'password' => 'PassTwo@123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($parent2);
    }
}
