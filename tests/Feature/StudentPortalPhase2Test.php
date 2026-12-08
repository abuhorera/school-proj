<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\CanteenWallet;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseEnrolment;
use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Models\FeeChallan;
use App\Models\FeeFineRule;
use App\Models\Guardian;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\OnlinePayment;
use App\Models\OnlineQuestion;
use App\Models\PtmMeeting;
use App\Models\StudentDocument;
use App\Models\StudentFeeAllocation;
use App\Models\StudentLeaveRequest;
use App\Models\StudyHomework;
use App\Models\StudyHomeworkSubmission;
use App\Models\Subject;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class StudentPortalPhase2Test extends TestCase
{
    use RefreshDatabase;
    use BuildsFeeFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('');
    }

    private function createStudentUser(array $studentAttrs = [], array $userAttrs = []): array
    {
        $school = $this->makeSchool();
        $user = User::factory()->create(array_merge([
            'name' => 'Test Student',
            'email' => 'stu.' . uniqid() . '@student.local',
            'role' => 'STUDENT',
            'school_id' => $school->id,
            'password' => Hash::make('Student@123'),
            'must_change_password' => false,
            'is_active' => true,
        ], $userAttrs));

        $student = $this->makeStudent(array_merge([
            'user_id' => $user->id,
            'student_email' => $user->email,
        ], $studentAttrs));

        return [$student, $user];
    }

    public function test_parent_selected_child_persists_across_portal_pages_via_session()
    {
        $school = $this->makeSchool();
        [$class, $section] = $this->makeClassWithSection();

        $parent = User::factory()->create([
            'name' => 'Parent User',
            'email' => 'parent.' . uniqid() . '@test.local',
            'role' => 'PARENT',
            'school_id' => $school->id,
            'must_change_password' => false,
        ]);

        $child1 = $this->makeStudent(['first_name' => 'Ananya', 'last_name' => 'Roy', 'admission_no' => 'ADM-C1'], $class, $section);
        $child2 = $this->makeStudent(['first_name' => 'Kabir', 'last_name' => 'Roy', 'admission_no' => 'ADM-C2'], $class, $section);
        Guardian::whereIn('student_id', [$child1->id, $child2->id])->update(['parent_account_id' => $parent->id]);

        // Select child 2 on dashboard
        $this->actingAs($parent)->get(route('dashboard', ['student_id' => $child2->id]))
            ->assertOk()
            ->assertSee('Kabir Roy');

        // Navigate to Campus ID Card without ?student_id= -> remembers child 2
        $this->actingAs($parent)->get(route('portal.campus'))
            ->assertOk()
            ->assertSee('ADM-C2')
            ->assertSee('Kabir Roy');
    }

    public function test_student_can_reset_password_via_admission_number()
    {
        [$student, $user] = $this->createStudentUser(['admission_no' => 'ADM-RESET-01']);

        $this->get(route('password.request'))->assertOk();

        $this->post(route('password.email'), [
            'login' => 'ADM-RESET-01',
        ])->assertSessionHas('status');

        $row = DB::table('password_resets')->where('email', $user->email)->first();
        $this->assertNotNull($row);

        // Replace hashed token with known token for testing reset form submission
        DB::table('password_resets')->where('email', $user->email)->update([
            'token' => Hash::make('test-reset-token-123'),
        ]);

        $this->get(route('password.reset', ['token' => 'test-reset-token-123', 'email' => $user->email]))
            ->assertOk();

        $this->post(route('password.update'), [
            'token' => 'test-reset-token-123',
            'email' => $user->email,
            'password' => 'BrandNewPass@2026',
            'password_confirmation' => 'BrandNewPass@2026',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('BrandNewPass@2026', $user->fresh()->password));
        $this->assertDatabaseMissing('password_resets', ['email' => $user->email]);
    }

    public function test_admin_can_bulk_provision_student_portal_accounts_and_export_csv()
    {
        $school = $this->makeSchool();
        $admin = User::factory()->create(['role' => 'SCHOOL_ADMIN', 'school_id' => $school->id]);
        [$class, $section] = $this->makeClassWithSection();

        $s1 = $this->makeStudent(['admission_no' => 'ADM-BULK-1', 'user_id' => null], $class, $section);
        $s2 = $this->makeStudent(['admission_no' => 'ADM-BULK-2', 'user_id' => null], $class, $section);

        $response = $this->actingAs($admin)->post(route('students.portal-account.bulk'), [
            'class_id' => $class->id,
            'download_csv' => 1,
        ]);

        $response->assertOk();
        $this->assertStringContainsString('ADM-BULK-1', $response->getContent());
        $this->assertStringContainsString('ADM-BULK-2', $response->getContent());
        $this->assertNotNull($s1->fresh()->user_id);
        $this->assertNotNull($s2->fresh()->user_id);
    }

    public function test_exam_schedule_and_admit_card_render_and_block_other_students()
    {
        [$studentA, $userA] = $this->createStudentUser(['admission_no' => 'ADM-EX-A', 'first_name' => 'Aarav']);
        [$studentB] = $this->createStudentUser(['admission_no' => 'ADM-EX-B', 'first_name' => 'Vihaan']);

        $school = $this->makeSchool();
        $session = $this->makeSession($school);
        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Physics', 'code' => 'PHY-5']);

        $exam = Exam::create([
            'school_id' => $school->id,
            'session_id' => $session->id,
            'name' => 'Mid Term 2026',
            'term' => 'Term 1',
            'type' => 'Term Exam',
            'start_date' => now()->addDays(5)->toDateString(),
            'is_published' => false,
        ]);

        ExamSchedule::create([
            'exam_id' => $exam->id,
            'class_id' => $studentA->latestEnrollment->class_id,
            'subject_id' => $subject->id,
            'exam_date' => now()->addDays(6)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'max_marks' => 100,
        ]);

        $this->actingAs($userA)->get(route('portal.exam-schedule'))
            ->assertOk()
            ->assertSee('Mid Term 2026')
            ->assertSee('Physics');

        $this->actingAs($userA)->get(route('portal.admit-card', ['student_id' => $studentA->id, 'exam_id' => $exam->id, 'format' => 'detailed']))
            ->assertOk()
            ->assertSee('Aarav')
            ->assertSee('Physics');

        // IDOR block on Student B's admit card
        $this->actingAs($userA)->get(route('portal.admit-card', ['student_id' => $studentB->id, 'exam_id' => $exam->id]))
            ->assertForbidden();
    }

    public function test_multi_choice_online_exam_and_homework_download_and_grading()
    {
        Storage::fake('public');

        $school = $this->makeSchool();
        $session = $this->makeSession($school);
        $admin = User::factory()->create(['role' => 'SCHOOL_ADMIN', 'school_id' => $school->id]);
        [$student, $user] = $this->createStudentUser(['admission_no' => 'ADM-CBT-1']);
        $enrollment = $student->latestEnrollment;
        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Biology', 'code' => 'BIO-5']);

        // Homework with teacher file + submission grading
        Storage::disk('public')->put('homeworks/sheet1.pdf', 'pdf-content');
        $hw = StudyHomework::create([
            'school_id' => $school->id,
            'school_class_id' => $enrollment->class_id,
            'section_id' => $enrollment->section_id,
            'subject_id' => $subject->id,
            'title' => 'Cell Structure',
            'due_date' => now()->addDays(2)->toDateString(),
            'file_path' => 'homeworks/sheet1.pdf',
            'status' => 'active',
        ]);

        $this->actingAs($user)->get(route('portal.homework.download', $hw->id))->assertOk();

        $sub = StudyHomeworkSubmission::create([
            'homework_id' => $hw->id,
            'student_id' => $student->id,
            'file_path' => 'homework_submissions/test.pdf',
            'file_name' => 'test.pdf',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('students.homework.grade', $sub->id), [
            'marks' => 9.5,
            'remarks' => 'Neat diagrams!',
            'status' => 'graded',
        ])->assertRedirect();

        $this->assertEquals('graded', $sub->fresh()->status);
        $this->assertEquals(9.5, (float) $sub->fresh()->marks);

        // Multiple choice CBT exam
        $exam = OnlineExam::create([
            'school_id' => $school->id,
            'session_id' => $session->id,
            'school_class_id' => $enrollment->class_id,
            'section_id' => $enrollment->section_id,
            'subject_id' => $subject->id,
            'title' => 'Bio Multi-Select Quiz',
            'duration' => 20,
            'total_marks' => 10,
            'passing_percentage' => 50,
            'status' => 'published',
        ]);

        $qMulti = OnlineQuestion::create([
            'school_id' => $school->id,
            'school_class_id' => $enrollment->class_id,
            'subject_id' => $subject->id,
            'question' => 'Select living kingdoms:',
            'question_type' => 'multiple_choice',
            'options' => [
                ['key' => 'A', 'text' => 'Plantae'],
                ['key' => 'B', 'text' => 'Mineral'],
                ['key' => 'C', 'text' => 'Animalia'],
            ],
            'correct_answers' => ['A', 'C'],
            'marks' => 10,
        ]);
        $exam->questions()->attach($qMulti->id, ['marks' => 10, 'sort_order' => 1]);

        $this->actingAs($user)->get(route('portal.online-exams.take', $exam->id))->assertOk();
        $this->actingAs($user)->post(route('portal.online-exams.submit', $exam->id), [
            'student_id' => $student->id,
            'answers' => [$qMulti->id => ['C', 'A']],
        ])->assertRedirect();

        $attempt = OnlineExamAttempt::where('online_exam_id', $exam->id)->where('student_id', $student->id)->first();
        $this->assertNotNull($attempt);
        $this->assertEquals(10.0, (float) $attempt->score_obtained);
        $this->assertEquals('Passed', $attempt->status);
    }

    public function test_portal_fees_shows_live_fines_generates_challan_and_initiates_online_payment()
    {
        config(['fees.challan_bank' => ['name' => 'State Bank of India', 'account' => '1234567890', 'ifsc' => 'SBIN0001']]);

        [$student, $user] = $this->createStudentUser(['admission_no' => 'ADM-FEE-1']);
        [$group, $masters] = $this->makeFeeGroup(['Annual Tuition' => 4000]);
        $master = $masters->first();
        $master->update(['due_date' => now()->subDays(10)->toDateString()]);

        FeeFineRule::create([
            'school_id' => $this->makeSchool()->id,
            'name' => 'Overdue Late Fine',
            'fee_master_id' => $master->id,
            'fine_type' => 'Fixed',
            'amount' => 150,
            'grace_days' => 0,
            'is_active' => true,
        ]);

        StudentFeeAllocation::create([
            'student_id' => $student->id,
            'fee_master_id' => $master->id,
            'discount_amount' => 0,
            'final_amount' => 4000,
            'paid_amount' => 0,
            'status' => StudentFeeAllocation::STATUS_UNPAID,
        ]);

        $this->actingAs($user)->get(route('portal.fees'))
            ->assertOk()
            ->assertSee('150.00')
            ->assertSee('Generate Bank Challan');

        $this->actingAs($user)->post(route('portal.fees.challan'), [
            'student_id' => $student->id,
        ])->assertRedirect(route('portal.fees', ['student_id' => $student->id]));

        $challan = FeeChallan::where('student_id', $student->id)->first();
        $this->assertNotNull($challan);
        $this->assertEquals(4000.0, (float) $challan->amount);

        $this->actingAs($user)->get(route('portal.fees.challan.print', $challan->id))
            ->assertOk()
            ->assertSee($challan->challan_no);

        $this->actingAs($user)->post(route('portal.fees.pay-online'), [
            'student_id' => $student->id,
            'payment_mode' => 'UPI',
        ])->assertRedirect(route('portal.fees', ['student_id' => $student->id]));

        $this->assertDatabaseHas('online_payments', [
            'student_id' => $student->id,
            'status' => 'Pending',
            'payment_mode' => 'UPI',
        ]);
    }

    public function test_leave_approval_syncs_excused_attendance_and_attachment_downloads()
    {
        Storage::fake('public');
        $school = $this->makeSchool();
        $admin = User::factory()->create(['role' => 'SCHOOL_ADMIN', 'school_id' => $school->id]);
        [$student, $user] = $this->createStudentUser(['admission_no' => 'ADM-LV-1']);

        Storage::disk('public')->put('student_leaves/note.pdf', 'medical');
        $leave = StudentLeaveRequest::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'user_id' => $user->id,
            'from_date' => '2026-12-01',
            'to_date' => '2026-12-02',
            'leave_type' => 'Sick',
            'reason' => 'Doctor advised rest.',
            'attachment_path' => 'student_leaves/note.pdf',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('portal.leave.attachment', $leave->id))->assertOk();

        $this->actingAs($admin)->post(route('students.leave-requests.review', $leave->id), [
            'status' => 'approved',
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'date' => '2026-12-01',
            'status' => 'excused',
        ]);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'date' => '2026-12-02',
            'status' => 'excused',
        ]);
    }

    public function test_connected_erp_modules_and_admin_module_toggles()
    {
        Storage::fake('public');
        $school = $this->makeSchool();
        $admin = User::factory()->create(['role' => 'SCHOOL_ADMIN', 'school_id' => $school->id]);
        [$student, $user] = $this->createStudentUser(['admission_no' => 'ADM-MOD-1']);

        // Course & Enrolment
        $cat = CourseCategory::create(['name' => 'Coding']);
        $course = Course::create(['category_id' => $cat->id, 'title' => 'Python Basics', 'status' => 'published']);
        CourseEnrolment::create([
            'course_id' => $course->id,
            'user_type' => 'student',
            'user_id' => $user->id,
            'student_id' => $student->id,
            'progress_pct' => 60,
            'completed_lessons_count' => 3,
            'total_lessons_count' => 5,
            'status' => 'on_track',
        ]);

        // Canteen Wallet
        $wallet = CanteenWallet::create([
            'wallet_no' => 'CW-001',
            'holder_type' => 'student',
            'holder_id' => $student->id,
            'balance' => 350,
            'daily_limit' => 100,
            'status' => 'active',
        ]);

        // PTM, Survey, Document
        PtmMeeting::create([
            'school_id' => $school->id,
            'class_id' => $student->latestEnrollment->class_id,
            'title' => 'Term 1 PTM',
            'meeting_date' => now()->addDays(4)->toDateString(),
            'start_time' => '09:30',
            'end_time' => '12:30',
            'mode' => 'In-Person',
            'status' => 'Scheduled',
        ]);

        $survey = Survey::create([
            'school_id' => $school->id,
            'title' => 'Campus Feedback',
            'access_token' => 'SRV-TOKEN-1',
            'status' => 'published',
        ]);
        $sq = SurveyQuestion::create([
            'survey_id' => $survey->id,
            'order_num' => 1,
            'question_text' => 'Rate campus cleanliness (1-5)',
            'question_type' => 'rating_scale',
            'scale_min' => 1,
            'scale_max' => 5,
        ]);

        Storage::disk('public')->put('docs/bonafide.pdf', 'doc');
        $doc = StudentDocument::create([
            'student_id' => $student->id,
            'name' => 'Bonafide.pdf',
            'file_path' => 'docs/bonafide.pdf',
            'file_size' => 100,
        ]);

        $this->actingAs($user)->get(route('portal.courses'))->assertOk()->assertSee('Python Basics');
        $this->actingAs($user)->get(route('portal.campus'))->assertOk()->assertSee('350.00');
        $this->actingAs($user)->post(route('portal.canteen.limit'), [
            'student_id' => $student->id,
            'parent_daily_limit' => 150,
        ])->assertRedirect();
        $this->assertEquals(150.0, (float) $wallet->fresh()->parent_daily_limit);

        $this->actingAs($user)->get(route('portal.engagement'))
            ->assertOk()
            ->assertSee('Term 1 PTM')
            ->assertSee('Campus Feedback')
            ->assertSee('Bonafide.pdf');

        $this->actingAs($user)->post(route('portal.surveys.submit', $survey->id), [
            'student_id' => $student->id,
            'answers' => [$sq->id => 5],
        ])->assertRedirect();
        $this->assertDatabaseHas('survey_responses', ['survey_id' => $survey->id, 'student_id' => $student->id]);

        $this->actingAs($user)->post(route('portal.complaints.store'), [
            'student_id' => $student->id,
            'complaint_type' => 'Transport',
            'description' => 'Bus arrives 10 mins late at Stop 4.',
        ])->assertRedirect();
        $this->assertDatabaseHas('complaints', ['complaint_type' => 'Transport']);

        $this->actingAs($user)->get(route('portal.documents.download', $doc->id))->assertOk();

        // Admin disables 'courses' module -> student receives 403
        $this->actingAs($admin)->post(route('settings.portal-modules.update'), [
            'modules' => [
                'timetable' => '1',
                'attendance' => '1',
                'academics' => '1',
                'progress_reports' => '1',
                'online_exams' => '1',
                'fees' => '1',
                'canteen' => '1',
                'notices' => '1',
                'campus' => '1',
                'engagement' => '1',
                'ai_helper' => '1',
                // 'courses' omitted => false
            ],
        ])->assertRedirect();

        $this->actingAs($user)->get(route('portal.courses'))->assertForbidden();
    }
}
