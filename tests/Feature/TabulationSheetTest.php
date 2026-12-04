<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\ClassSubject;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamSchedule;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentElective;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class TabulationSheetTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private AcademicSession $session;
    private SchoolClass $class;
    private Section $section;
    private Student $s1;
    private Student $s2;
    private Subject $math;
    private Subject $english;
    private Subject $sanskrit;
    private Exam $exam;
    private ExamSchedule $mathSched;
    private ExamSchedule $engSched;
    private ExamSchedule $sanSched;

    protected function setUp(): void
    {
        parent::setUp();
        $school = $this->makeSchool();

        $this->session = AcademicSession::create([
            'school_id' => $school->id,
            'name' => '2026-27',
            'start_date' => '2026-04-01',
            'end_date' => '2027-03-31',
        ]);
        $this->session->makeCurrent();

        $this->class = SchoolClass::create(['school_id' => $school->id, 'name' => 'STD-VI']);
        $this->section = Section::create(['class_id' => $this->class->id, 'name' => 'A']);

        $this->s1 = Student::create([
            'school_id' => $school->id,
            'admission_no' => 'ADM-101',
            'roll_no' => '1',
            'first_name' => 'Aarav',
            'last_name' => 'Das',
            'status' => 'active',
        ]);
        $this->s2 = Student::create([
            'school_id' => $school->id,
            'admission_no' => 'ADM-102',
            'roll_no' => '2',
            'first_name' => 'Meera',
            'last_name' => 'Sen',
            'status' => 'active',
        ]);

        foreach ([$this->s1, $this->s2] as $st) {
            StudentEnrollment::create([
                'student_id' => $st->id,
                'session_id' => $this->session->id,
                'class_id' => $this->class->id,
                'section_id' => $this->section->id,
                'enrolled_at' => now(),
            ]);
        }

        Grade::create(['school_id' => $school->id, 'name' => 'A1', 'min_percentage' => 91, 'max_percentage' => 100, 'grade_point' => 10]);
        Grade::create(['school_id' => $school->id, 'name' => 'A2', 'min_percentage' => 81, 'max_percentage' => 90.99, 'grade_point' => 9]);
        Grade::create(['school_id' => $school->id, 'name' => 'B1', 'min_percentage' => 71, 'max_percentage' => 80.99, 'grade_point' => 8]);
        Grade::create(['school_id' => $school->id, 'name' => 'D', 'min_percentage' => 33, 'max_percentage' => 70.99, 'grade_point' => 4]);
        Grade::create(['school_id' => $school->id, 'name' => 'E', 'min_percentage' => 0, 'max_percentage' => 32.99, 'grade_point' => 0]);

        $this->math = Subject::create(['school_id' => $school->id, 'name' => 'Mathematics', 'code' => 'MATH']);
        $this->english = Subject::create(['school_id' => $school->id, 'name' => 'English', 'code' => 'ENG']);
        $this->sanskrit = Subject::create(['school_id' => $school->id, 'name' => 'Sanskrit', 'code' => 'SAN', 'is_elective' => true]);

        $this->exam = Exam::create([
            'school_id' => $school->id,
            'session_id' => $this->session->id,
            'name' => 'Half Yearly 2026',
            'type' => 'Term Exam',
            'term' => 'Term 1',
            'status' => 'Active',
        ]);

        // Direct marks schedule (Math / 100)
        $this->mathSched = ExamSchedule::create([
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'subject_id' => $this->math->id,
            'exam_date' => '2026-09-10',
            'max_marks' => 100,
            'pass_marks' => 33,
        ]);

        // CBSE Component marks schedule (English 10+5+5+80 = 100)
        $this->engSched = ExamSchedule::create([
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'subject_id' => $this->english->id,
            'exam_date' => '2026-09-12',
            'periodic_max' => 10,
            'notebook_max' => 5,
            'sea_max' => 5,
            'written_max' => 80,
            'max_marks' => 100,
            'pass_marks' => 33,
        ]);

        // Elective schedule (Sanskrit / 100) - opted by s1 only
        $this->sanSched = ExamSchedule::create([
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'subject_id' => $this->sanskrit->id,
            'exam_date' => '2026-09-14',
            'max_marks' => 100,
            'pass_marks' => 33,
        ]);
        StudentElective::create([
            'student_id' => $this->s1->id,
            'session_id' => $this->session->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->sanskrit->id,
        ]);
    }

    public function test_admin_can_fill_direct_and_component_marks_and_view_register_and_export(): void
    {
        $this->actingAsAdmin();

        $this->get(route('exams.tabulation', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
        ]))
            ->assertOk()
            ->assertSee('Save Tabulation')
            ->assertSee('Mathematics')
            ->assertSee('English')
            ->assertSee('Print Register View');

        $this->post(route('exams.tabulation.save'), [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'entries' => [
                $this->s1->id => [
                    $this->mathSched->id => ['marks' => 92],
                    $this->engSched->id => ['periodic' => 9.5, 'notebook' => 5, 'sea' => 5, 'written' => 76],
                    $this->sanSched->id => ['marks' => 85],
                ],
                $this->s2->id => [
                    $this->mathSched->id => ['marks' => 64],
                    $this->engSched->id => ['absent' => 1],
                    // s2 did not opt for Sanskrit; even if passed, should be skipped
                    $this->sanSched->id => ['marks' => 77],
                ],
            ],
        ])->assertRedirect();

        $m1Math = ExamMark::where('exam_schedule_id', $this->mathSched->id)->where('student_id', $this->s1->id)->firstOrFail();
        $this->assertEquals(92.0, (float) $m1Math->marks_obtained);
        $this->assertSame('A1', $m1Math->grade);

        $m1Eng = ExamMark::where('exam_schedule_id', $this->engSched->id)->where('student_id', $this->s1->id)->firstOrFail();
        $this->assertEquals(95.5, (float) $m1Eng->marks_obtained);
        $this->assertSame('A1', $m1Eng->grade);

        $m2Eng = ExamMark::where('exam_schedule_id', $this->engSched->id)->where('student_id', $this->s2->id)->firstOrFail();
        $this->assertTrue((bool) $m2Eng->is_absent);
        $this->assertSame('AB', $m2Eng->grade);

        // Elective skipped for s2
        $this->assertNull(
            ExamMark::where('exam_schedule_id', $this->sanSched->id)->where('student_id', $this->s2->id)->first()
        );

        // Register mode renders totals, ranks, summary stats, and official signature footer
        $this->get(route('exams.tabulation', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'view_mode' => 'register',
        ]))
            ->assertOk()
            ->assertSee('Official Examination Tabulation Register')
            ->assertSee('Mathematics: 2/2')
            ->assertSee('Subject Summary')
            ->assertSee('272.5/300')
            ->assertSee('PASSED')
            ->assertSee('NOT PASSED')
            ->assertSee('Class Teacher')
            ->assertSee('Principal');

        $csvRes = $this->get(route('exams.tabulation.export', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
        ]));
        $csvRes->assertOk();
        $csvText = $csvRes->streamedContent();
        $this->assertStringContainsString('English - PT (10)', $csvText);
        $this->assertStringContainsString('English - Total (100)', $csvText);
        $this->assertStringContainsString('AB', $csvText);
        $this->assertStringContainsString('N/A', $csvText);
    }

    public function test_clear_existing_mark_deletes_record_and_all_sections_teacher_sees_section_dropdown_and_dashboard_links(): void
    {
        $secB = Section::create(['class_id' => $this->class->id, 'name' => 'B']);
        $teacherUser = User::factory()->create([
            'school_id' => 1,
            'role' => 'TEACHER',
            'email' => 'allsec.teacher@school.test',
        ]);
        $staff = Staff::create([
            'school_id' => 1,
            'user_id' => $teacherUser->id,
            'employee_id' => 'EMP-702',
            'first_name' => 'Alok',
            'last_name' => 'Nath',
            'email' => 'allsec.teacher@school.test',
            'designation' => 'Teacher',
            'department' => 'Academics',
            'status' => 'active',
        ]);

        // Assigned to ALL sections of class (section_id = null) for Mathematics
        ClassSubject::create([
            'class_id' => $this->class->id,
            'section_id' => null,
            'subject_id' => $this->math->id,
            'teacher_id' => $staff->id,
        ]);
        $this->section->update(['in_charge_teacher_id' => $staff->id]);

        $this->actingAs($teacherUser);

        // Dashboard shows quick Tabulation links
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tabulation Sheet')
            ->assertSee('Tabulation Register');

        // Section dropdown includes both Section A and Section B (not empty!) and hides sidebar/header on print
        $res = $this->get(route('exams.tabulation', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
        ]));
        $res->assertOk()
            ->assertSee('value="' . $this->section->id . '"', false)
            ->assertSee('value="' . $secB->id . '"', false)
            ->assertSee('class="no-print bg-slate-900', false)
            ->assertSee('id="main-sidebar" class="no-print', false);

        // Save mark, then explicitly clear it with clear=1
        $this->post(route('exams.tabulation.save'), [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'entries' => [
                $this->s1->id => [
                    $this->mathSched->id => ['marks' => 75],
                ],
            ],
        ])->assertRedirect();
        $this->assertSame(1, ExamMark::count());

        $this->post(route('exams.tabulation.save'), [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'entries' => [
                $this->s1->id => [
                    $this->mathSched->id => ['marks' => '', 'clear' => '1'],
                ],
            ],
        ])->assertRedirect();
        $this->assertSame(0, ExamMark::count());

        // Scoped teacher cannot clear another teacher's subject
        $this->post(route('exams.tabulation.save'), [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'entries' => [
                $this->s1->id => [
                    $this->engSched->id => ['clear' => '1'],
                ],
            ],
        ])->assertForbidden();
    }

    public function test_teacher_edits_only_assigned_subject_even_if_class_teacher_and_cannot_save_others(): void
    {
        $teacherUser = User::factory()->create([
            'school_id' => 1,
            'role' => 'TEACHER',
            'email' => 'math.teacher@school.test',
        ]);

        $staff = Staff::create([
            'school_id' => 1,
            'user_id' => $teacherUser->id,
            'employee_id' => 'EMP-701',
            'first_name' => 'Ritu',
            'last_name' => 'Verma',
            'email' => 'math.teacher@school.test',
            'designation' => 'Teacher',
            'department' => 'Academics',
            'status' => 'active',
        ]);

        // Even as Class Teacher of Section A, she ONLY teaches Mathematics (NOT English)
        $this->section->update(['in_charge_teacher_id' => $staff->id]);
        ClassSubject::create([
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->math->id,
            'teacher_id' => $staff->id,
        ]);

        $this->actingAs($teacherUser);

        $this->get(route('exams.tabulation', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
        ]))
            ->assertOk()
            ->assertSee('Assigned Subject Edit Mode (1/3 editable)')
            ->assertSee('entries[' . $this->s1->id . '][' . $this->mathSched->id . '][marks]')
            ->assertDontSee('entries[' . $this->s1->id . '][' . $this->engSched->id . '][written]');

        // Allowed: saving Math
        $this->post(route('exams.tabulation.save'), [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'entries' => [
                $this->s1->id => [
                    $this->mathSched->id => ['marks' => 88],
                ],
            ],
        ])->assertRedirect();

        $this->assertEquals(88.0, (float) ExamMark::where('exam_schedule_id', $this->mathSched->id)->where('student_id', $this->s1->id)->value('marks_obtained'));

        // Forbidden: forged POST attempting to edit English (assigned to another teacher)
        $this->post(route('exams.tabulation.save'), [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'entries' => [
                $this->s1->id => [
                    $this->engSched->id => ['written' => 70],
                ],
            ],
        ])->assertForbidden();
    }

    public function test_locked_exam_blocks_tabulation_save_and_validation_rejects_excess_marks_and_ignores_blanks(): void
    {
        $this->actingAsAdmin();

        // Exceeding component max triggers validation error
        $this->post(route('exams.tabulation.save'), [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'entries' => [
                $this->s1->id => [
                    $this->engSched->id => ['periodic' => 15, 'written' => 50],
                ],
            ],
        ])->assertSessionHasErrors("entries.{$this->s1->id}.{$this->engSched->id}");

        // Blank entries must not store zero
        $this->post(route('exams.tabulation.save'), [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'entries' => [
                $this->s1->id => [
                    $this->mathSched->id => ['marks' => ''],
                ],
            ],
        ])->assertRedirect();
        $this->assertSame(0, ExamMark::count());

        // Locked exam refuses saves
        $this->exam->update(['is_locked' => true]);

        $this->get(route('exams.tabulation', [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
        ]))
            ->assertOk()
            ->assertSee('Exam Locked (Read-Only)')
            ->assertDontSee('Save Tabulation Marks');

        $this->post(route('exams.tabulation.save'), [
            'exam_id' => $this->exam->id,
            'class_id' => $this->class->id,
            'entries' => [
                $this->s1->id => [
                    $this->mathSched->id => ['marks' => 90],
                ],
            ],
        ])->assertSessionHas('error');

        $this->assertSame(0, ExamMark::count());
    }
}
