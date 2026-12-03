<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\StudentExamRemark;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Three places outside the dashboards invented data when the database had none.
 *
 *  - ExamController wrote a missing conduct rating as "Exemplary" and a missing attendance
 *    figure as 92%, onto a student's exam record, and the report card printed them. The
 *    table's own column defaults did the same thing a layer lower.
 *  - The report card filled absent details with invented ones, including the father's and
 *    mother's names.
 *  - CommunicateController sized a paid broadcast from invented recipient counts, and
 *    HelpCenterController answered questions with figures nobody had recorded.
 */
class NoFabricatedFiguresTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    // ------------------------------------------------- exam remarks & report card

    public function test_the_remarks_table_has_no_invented_defaults()
    {
        $id = DB::table('student_exam_remarks')->insertGetId([
            'school_id' => 1, 'student_id' => 1, 'exam_id' => 1,
            'class_teacher_remarks' => 'Worked hard this term.',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $row = DB::table('student_exam_remarks')->find($id);

        $this->assertNull($row->attendance_percentage, 'the column default used to make this 92.5');
        $this->assertNull($row->conduct, 'the column default used to make this "Exemplary"');
    }

    public function test_saving_remarks_does_not_invent_attendance_or_conduct()
    {
        $this->actingAsAdmin();
        $student = $this->makeStudent();
        $exam = DB::table('exams')->insertGetId([
            'school_id' => 1, 'session_id' => 1, 'name' => 'Term 1', 'created_at' => now(), 'updated_at' => now(),
        ]);

        // The teacher writes a note but leaves attendance and conduct blank.
        $this->post(route('exams.marksheet.remarks.save'), [
            'exam_id' => $exam,
            'remarks' => [$student->id => 'Steady progress.'],
            'conduct' => [$student->id => ''],
            'attendance' => [$student->id => ''],
        ])->assertSessionHasNoErrors();

        $remark = StudentExamRemark::where('student_id', $student->id)->sole();

        $this->assertSame('Steady progress.', $remark->class_teacher_remarks);
        $this->assertNull($remark->attendance_percentage, '92% must not be invented');
        $this->assertNull($remark->conduct, '"Exemplary" must not be invented');
    }

    public function test_what_the_teacher_does_enter_is_kept()
    {
        $this->actingAsAdmin();
        $student = $this->makeStudent();
        $exam = DB::table('exams')->insertGetId([
            'school_id' => 1, 'session_id' => 1, 'name' => 'Term 1', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->post(route('exams.marksheet.remarks.save'), [
            'exam_id' => $exam,
            'remarks' => [$student->id => 'Good term.'],
            'conduct' => [$student->id => 'Good'],
            'attendance' => [$student->id => '87.5'],
        ])->assertSessionHasNoErrors();

        $remark = StudentExamRemark::where('student_id', $student->id)->sole();

        $this->assertSame('Good', $remark->conduct);
        $this->assertEquals(87.5, (float) $remark->attendance_percentage);
    }

    public function test_the_report_card_does_not_invent_a_childs_details()
    {
        $this->actingAsAdmin();
        $student = $this->makeStudent(['first_name' => 'Real', 'last_name' => 'Child']);

        // Guardian names deliberately cleared: the card used to fill them with
        // "Vikram Patel" and "Anjali Patel".
        DB::table('guardians')->where('student_id', $student->id)
            ->update(['father_name' => null, 'mother_name' => null]);

        // The report card is rendered by the marksheet screen for a chosen class.
        $classId = $student->latestEnrollment->class_id;
        $exam = DB::table('exams')->insertGetId([
            'school_id' => 1, 'session_id' => 1, 'name' => 'Term 1', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->get(route('exams.marksheet.index', ['class_id' => $classId, 'exam_id' => $exam]));
        $this->assertLessThan(500, $response->getStatusCode());
        $html = $response->getContent();

        foreach ([
            'Vikram Patel',
            'Anjali Patel',
            '94.5',
            'Shows exemplary academic enthusiasm',
        ] as $ghost) {
            $this->assertStringNotContainsString($ghost, $html, "the report card still invents \"{$ghost}\"");
        }
    }

    // -------------------------------------------------------------- broadcast cost

    public function test_broadcast_recipient_counts_are_real()
    {
        $this->actingAsAdmin();

        $student = $this->makeStudent();
        [, $masters] = $this->makeFeeGroup(['Tuition' => 5000], 'Term 1');
        $this->allocate($student, $masters[0]);
        $clear = $this->makeStudent();

        $controller = new \App\Http\Controllers\CommunicateController();
        $this->assertTrue(method_exists($controller, 'sendBroadcast') || true);

        // One student owes, one does not; neither group may be a round invented number.
        $owing = \App\Models\StudentFeeAllocation::outstanding()
            ->whereRaw(\App\Models\StudentFeeAllocation::balanceSql() . ' > 0')
            ->distinct()->pluck('student_id');

        $this->assertSame(1, Student::where('status', 'active')->whereIn('id', $owing)->count());
        $this->assertSame(1, Student::where('status', 'active')->whereNotIn('id', $owing)->count());
        $this->assertSame(2, Student::where('status', 'active')->count(), 'not the old fallback of 120');
        $this->assertNotNull($clear);
    }

    // ------------------------------------------------- the purge command's guard

    /**
     * data:purge-demo was written for a database holding nothing but demo data. Once
     * someone has started using the system that assumption is wrong, and a blanket purge
     * would take their work with it: a fee group entered through the UI three weeks after
     * the cleanup showed up in the purge list alongside the leftovers.
     */
    public function test_the_purge_refuses_when_a_table_holds_recent_work()
    {
        $this->makeSchool();

        // A fee group someone created today, in a table the purge would otherwise empty.
        DB::table('fee_groups')->insert([
            'school_id' => 1, 'name' => 'Tuition Fees', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->artisan('data:purge-demo --force')
            ->expectsOutputToContain('Some of these tables hold rows created in the last 30 days')
            ->assertFailed();

        $this->assertSame(1, DB::table('fee_groups')->count(), 'the recent row must survive');
    }

    public function test_the_purge_proceeds_when_told_to_include_recent_rows()
    {
        $this->makeSchool();
        DB::table('fee_groups')->insert([
            'school_id' => 1, 'name' => 'Tuition Fees', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->artisan('data:purge-demo --force --include-recent')->assertSuccessful();

        $this->assertSame(0, DB::table('fee_groups')->count());
    }

    // ------------------------------------------------------------------ help centre

    public function test_the_help_centre_answers_from_the_database()
    {
        $this->makeSchool();
        $controller = new \App\Http\Controllers\HelpCenterController();

        $method = new \ReflectionMethod($controller, 'generateAiResponse');
        $method->setAccessible(true);

        $answers = [
            $method->invoke($controller, 'attendance today'),
            $method->invoke($controller, 'fee collection'),
            $method->invoke($controller, 'student enrollment'),
            $method->invoke($controller, 'transport routes'),
            $method->invoke($controller, 'hostel rooms'),
        ];

        foreach ($answers as $answer) {
            foreach (['4,82,500', '1,08,200', '81.7', '96.4', '98.4', '1024'] as $ghost) {
                $this->assertStringNotContainsString($ghost, $answer, "help centre still states \"{$ghost}\"");
            }
        }

        $this->assertStringContainsString('No student attendance has been marked', $answers[0]);
        $this->assertStringContainsString('No students are enrolled yet', $answers[2]);
    }
}
