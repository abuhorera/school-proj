<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\FeePayment;
use App\Models\Notice;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineQuestion;
use App\Models\StudentFeeAllocation;
use App\Models\StudentLeaveRequest;
use App\Models\StudentProfileUpdateRequest;
use App\Models\StudyHomework;
use App\Models\StudyMaterial;
use App\Models\Subject;
use App\Models\TimeSlot;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use RefreshDatabase;
    use BuildsFeeFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('');
    }

    private function createStudentWithPortalUser(array $studentAttrs = [], array $userAttrs = [], string $password = 'Student@123'): array
    {
        $school = $this->makeSchool();
        $user = User::factory()->create(array_merge([
            'name' => 'Aarav Sharma',
            'email' => 'aarav.' . uniqid() . '@student.local',
            'role' => 'STUDENT',
            'school_id' => $school->id,
            'password' => Hash::make($password),
            'must_change_password' => false,
            'is_active' => true,
        ], $userAttrs));

        $student = $this->makeStudent(array_merge([
            'first_name' => 'Aarav',
            'last_name' => 'Sharma',
            'user_id' => $user->id,
            'student_email' => $user->email,
        ], $studentAttrs));

        return [$student, $user];
    }

    public function test_login_page_shows_student_portal_panel_and_dialog()
    {
        $this->makeSchool();

        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Student &amp; Parent Portal', false);
        $response->assertSee('id="student-login-dialog"', false);
        $response->assertSee('name="panel" value="student"', false);
        $response->assertSee('name="login"', false);
    }

    public function test_student_can_sign_in_with_admission_number()
    {
        [$student, $user] = $this->createStudentWithPortalUser(['admission_no' => 'ADM-2026-101']);

        $response = $this->post('/login', [
            'panel' => 'student',
            'login' => 'adm-2026-101',
            'password' => 'Student@123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_student_can_sign_in_with_email()
    {
        [$student, $user] = $this->createStudentWithPortalUser();

        $response = $this->post('/login', [
            'panel' => 'student',
            'login' => $user->email,
            'password' => 'Student@123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_student_panel_rejects_bad_password_and_flashes_panel()
    {
        [$student] = $this->createStudentWithPortalUser(['admission_no' => 'ADM-2026-102']);

        $response = $this->from('/login')->post('/login', [
            'panel' => 'student',
            'login' => 'ADM-2026-102',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_suspended_or_transferred_student_cannot_sign_in()
    {
        [$inactiveStudent] = $this->createStudentWithPortalUser([
            'admission_no' => 'ADM-2026-103',
            'status' => 'transferred',
        ]);

        $this->post('/login', [
            'panel' => 'student',
            'login' => $inactiveStudent->admission_no,
            'password' => 'Student@123',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        [$suspendedStudent] = $this->createStudentWithPortalUser(
            ['admission_no' => 'ADM-2026-104'],
            ['is_active' => false]
        );

        $this->post('/login', [
            'panel' => 'student',
            'login' => $suspendedStudent->admission_no,
            'password' => 'Student@123',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_staff_cannot_sign_in_via_student_panel()
    {
        $this->makeSchool();
        User::factory()->create([
            'email' => 'teacher@test.local',
            'role' => 'TEACHER',
            'password' => Hash::make('Teacher@123'),
        ]);

        $this->post('/login', [
            'panel' => 'student',
            'login' => 'teacher@test.local',
            'password' => 'Teacher@123',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_first_time_student_is_forced_to_change_password()
    {
        [$student, $user] = $this->createStudentWithPortalUser(
            ['admission_no' => 'ADM-2026-105'],
            ['must_change_password' => true]
        );

        $this->post('/login', [
            'panel' => 'student',
            'login' => 'ADM-2026-105',
            'password' => 'Student@123',
        ])->assertRedirect(route('portal.password.edit'));

        $this->actingAs($user)->get(route('portal.timetable'))
            ->assertRedirect(route('portal.password.edit'));

        $this->actingAs($user)->post(route('portal.password.update'), [
            'current_password' => 'Student@123',
            'password' => 'NewSecurePass@99',
            'password_confirmation' => 'NewSecurePass@99',
        ])->assertRedirect(route('dashboard'));

        $this->assertFalse((bool) $user->fresh()->must_change_password);
        $this->actingAs($user->fresh())->get(route('portal.timetable'))->assertOk();
    }

    public function test_student_portal_modules_render_and_submit_correctly()
    {
        Storage::fake('public');

        [$student, $user] = $this->createStudentWithPortalUser(['admission_no' => 'ADM-2026-200']);
        $school = $this->makeSchool();
        $enrollment = $student->latestEnrollment;
        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Mathematics', 'code' => 'MATH-5']);

        $slot = TimeSlot::create([
            'school_id' => $school->id,
            'name' => 'Period 1',
            'start_time' => '09:00:00',
            'end_time' => '09:45:00',
            'is_break' => false,
            'sort_order' => 1,
        ]);

        Timetable::create([
            'school_id' => $school->id,
            'class_id' => $enrollment->class_id,
            'section_id' => $enrollment->section_id,
            'day_of_week' => now()->format('l'),
            'time_slot_id' => $slot->id,
            'subject_id' => $subject->id,
            'room_number' => '101',
        ]);

        Attendance::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'type' => 'student',
            'date' => now()->toDateString(),
            'status' => 'present',
        ]);

        $homework = StudyHomework::create([
            'school_id' => $school->id,
            'school_class_id' => $enrollment->class_id,
            'section_id' => $enrollment->section_id,
            'subject_id' => $subject->id,
            'title' => 'Algebra Worksheet 1',
            'description' => 'Complete questions 1 to 10.',
            'due_date' => now()->addDays(2)->toDateString(),
            'status' => 'active',
        ]);

        StudyMaterial::create([
            'school_id' => $school->id,
            'school_class_id' => $enrollment->class_id,
            'subject_id' => $subject->id,
            'title' => 'Chapter 1 Notes',
            'type' => 'pdf',
            'content_link' => 'https://example.com/notes.pdf',
        ]);

        Notice::create([
            'school_id' => $school->id,
            'title' => 'Annual Sports Day',
            'description' => 'Sports Day is scheduled next Friday.',
            'target_role' => 'students',
            'published_date' => now()->toDateString(),
            'is_active' => true,
        ]);

        Event::create([
            'school_id' => $school->id,
            'title' => 'Science Fair',
            'event_date' => now()->addDays(10)->toDateString(),
            'location' => 'Main Auditorium',
        ]);

        [$group, $masters] = $this->makeFeeGroup(['Tuition Fee' => 5000]);
        $allocation = StudentFeeAllocation::create([
            'student_id' => $student->id,
            'fee_master_id' => $masters->first()->id,
            'discount_amount' => 0,
            'final_amount' => 5000,
            'paid_amount' => 2000,
            'status' => StudentFeeAllocation::STATUS_PARTIAL,
        ]);
        $payment = FeePayment::create([
            'student_id' => $student->id,
            'allocation_id' => $allocation->id,
            'invoice_no' => 'INV-PORTAL-001',
            'amount_paid' => 2000,
            'payment_method' => 'UPI',
            'payment_date' => now()->toDateString(),
            'status' => FeePayment::STATUS_ACTIVE,
        ]);

        // Dashboard + core read pages
        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Aarav Sharma')
            ->assertSee('Algebra Worksheet 1')
            ->assertSee('Annual Sports Day');

        $this->actingAs($user)->get(route('portal.timetable'))
            ->assertOk()
            ->assertSee('Mathematics')
            ->assertSee('Room 101');

        $this->actingAs($user)->get(route('portal.attendance'))
            ->assertOk()
            ->assertSee('100%');

        $this->actingAs($user)->get(route('portal.academics'))
            ->assertOk()
            ->assertSee('Algebra Worksheet 1')
            ->assertSee('Chapter 1 Notes');

        $this->actingAs($user)->get(route('portal.fees'))
            ->assertOk()
            ->assertSee('INV-PORTAL-001')
            ->assertSee('3,000.00');

        $this->actingAs($user)->get(route('portal.fees.receipt', $payment->id))
            ->assertOk()
            ->assertSee('INV-PORTAL-001');

        $this->actingAs($user)->get(route('portal.notices'))
            ->assertOk()
            ->assertSee('Annual Sports Day')
            ->assertSee('Science Fair');

        $this->actingAs($user)->get(route('portal.campus'))
            ->assertOk()
            ->assertSee('ADM-2026-200');

        $this->actingAs($user)->get(route('portal.profile'))
            ->assertOk()
            ->assertSee('Aarav Sharma');

        // Submit leave request
        $this->actingAs($user)->post(route('portal.leave.store'), [
            'student_id' => $student->id,
            'from_date' => now()->addDay()->toDateString(),
            'to_date' => now()->addDays(2)->toDateString(),
            'leave_type' => 'Sick',
            'reason' => 'High fever and doctor rest advised.',
        ])->assertRedirect(route('portal.attendance', ['student_id' => $student->id]));

        $this->assertDatabaseHas('student_leave_requests', [
            'student_id' => $student->id,
            'leave_type' => 'Sick',
            'status' => 'pending',
        ]);

        // Submit homework
        $this->actingAs($user)->post(route('portal.homework.submit', $homework->id), [
            'student_id' => $student->id,
            'file' => UploadedFile::fake()->create('worksheet.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('portal.academics', ['student_id' => $student->id]));

        $this->assertDatabaseHas('study_homework_submissions', [
            'homework_id' => $homework->id,
            'student_id' => $student->id,
            'file_name' => 'worksheet.pdf',
            'status' => 'submitted',
        ]);

        // Submit profile update request
        $this->actingAs($user)->post(route('portal.profile.request-update'), [
            'student_id' => $student->id,
            'field_group' => 'contact',
            'requested_phone' => '9876543210',
            'reason' => 'Updated student mobile number.',
        ])->assertRedirect(route('portal.profile', ['student_id' => $student->id]));

        $this->assertDatabaseHas('student_profile_update_requests', [
            'student_id' => $student->id,
            'field_group' => 'contact',
            'status' => 'pending',
        ]);
    }

    public function test_student_can_take_and_submit_online_exam()
    {
        [$student, $user] = $this->createStudentWithPortalUser(['admission_no' => 'ADM-2026-300']);
        $school = $this->makeSchool();
        $session = $this->makeSession($school);
        $enrollment = $student->latestEnrollment;
        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Science', 'code' => 'SCI-5']);

        $exam = OnlineExam::create([
            'school_id' => $school->id,
            'session_id' => $session->id,
            'school_class_id' => $enrollment->class_id,
            'section_id' => $enrollment->section_id,
            'subject_id' => $subject->id,
            'title' => 'Science Unit Quiz',
            'duration' => 15,
            'total_marks' => 10,
            'passing_percentage' => 40,
            'status' => 'published',
        ]);

        $q1 = OnlineQuestion::create([
            'school_id' => $school->id,
            'school_class_id' => $enrollment->class_id,
            'subject_id' => $subject->id,
            'question' => 'What is H2O?',
            'question_type' => 'single_choice',
            'options' => [
                ['key' => 'A', 'text' => 'Water'],
                ['key' => 'B', 'text' => 'Oxygen'],
            ],
            'correct_answers' => ['A'],
            'marks' => 10,
        ]);
        $exam->questions()->attach($q1->id, ['marks' => 10, 'sort_order' => 1]);

        $this->actingAs($user)->get(route('portal.online-exams'))
            ->assertOk()
            ->assertSee('Science Unit Quiz');

        $this->actingAs($user)->get(route('portal.online-exams.take', $exam->id))
            ->assertOk()
            ->assertSee('What is H2O?');

        $response = $this->actingAs($user)->post(route('portal.online-exams.submit', $exam->id), [
            'student_id' => $student->id,
            'answers' => [$q1->id => 'A'],
        ]);

        $attempt = OnlineExamAttempt::where('online_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        $this->assertNotNull($attempt);
        $this->assertEquals(10.0, (float) $attempt->score_obtained);
        $this->assertEquals('Passed', $attempt->status);
        $response->assertRedirect(route('portal.online-exams.result', $attempt->id));
    }

    public function test_student_isolation_prevents_accessing_admin_modules_or_other_students()
    {
        [$studentA, $userA] = $this->createStudentWithPortalUser(['admission_no' => 'ADM-2026-401']);
        [$studentB] = $this->createStudentWithPortalUser(
            ['admission_no' => 'ADM-2026-402'],
            ['email' => 'studentb.' . uniqid() . '@student.local'],
        );

        // Blocked from ERP admin modules
        $this->actingAs($userA)->get('/school/students')->assertForbidden();
        $this->actingAs($userA)->get('/school/collect-fees')->assertForbidden();

        // Cannot view Student B's fee receipt
        $otherPayment = FeePayment::create([
            'student_id' => $studentB->id,
            'invoice_no' => 'INV-OTHER-999',
            'amount_paid' => 1500,
            'payment_method' => 'Cash',
            'payment_date' => now()->toDateString(),
            'status' => FeePayment::STATUS_ACTIVE,
        ]);
        $this->actingAs($userA)->get(route('portal.fees.receipt', $otherPayment->id))->assertForbidden();

        // Cannot submit leave or profile update for Student B
        $this->actingAs($userA)->post(route('portal.leave.store'), [
            'student_id' => $studentB->id,
            'from_date' => now()->toDateString(),
            'to_date' => now()->toDateString(),
            'leave_type' => 'Sick',
            'reason' => 'Attempting IDOR submission.',
        ])->assertForbidden();
    }

    public function test_admin_can_provision_student_login_and_review_portal_requests()
    {
        $school = $this->makeSchool();
        $admin = User::factory()->create([
            'role' => 'SCHOOL_ADMIN',
            'school_id' => $school->id,
        ]);

        $student = $this->makeStudent([
            'admission_no' => 'ADM-2026-500',
            'first_name' => 'Riya',
            'last_name' => 'Verma',
        ]);

        $this->actingAs($admin)
            ->post(route('students.portal-account.provision', $student->id))
            ->assertRedirect();

        $student->refresh();
        $this->assertNotNull($student->user_id);
        $provisionedUser = User::find($student->user_id);
        $this->assertEquals('STUDENT', $provisionedUser->role_key);
        $this->assertTrue((bool) $provisionedUser->must_change_password);

        $leave = StudentLeaveRequest::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'from_date' => now()->toDateString(),
            'to_date' => now()->toDateString(),
            'leave_type' => 'Casual',
            'reason' => 'Family function',
            'status' => 'pending',
        ]);

        $profileReq = StudentProfileUpdateRequest::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'field_group' => 'contact',
            'requested_changes' => ['phone' => '9988776655'],
            'reason' => 'New phone',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->get(route('students.portal-requests'))
            ->assertOk()
            ->assertSee('Riya Verma')
            ->assertSee('Family function');

        $this->actingAs($admin)->post(route('students.leave-requests.review', $leave->id), [
            'status' => 'approved',
            'review_remarks' => 'Approved by principal.',
        ])->assertRedirect();

        $this->assertEquals('approved', $leave->fresh()->status);

        $this->actingAs($admin)->post(route('students.profile-requests.review', $profileReq->id), [
            'status' => 'approved',
        ])->assertRedirect();

        $this->assertEquals('approved', $profileReq->fresh()->status);
        $this->assertEquals('9988776655', $student->fresh()->student_phone);
    }
}
