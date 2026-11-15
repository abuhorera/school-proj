<?php

namespace Tests\Concerns;

use App\Models\AcademicSession;
use App\Models\FeeGroup;
use App\Models\FeeMaster;
use App\Models\FeeType;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentFeeAllocation;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Minimal, explicit fixtures for fee tests:
 * school → session → class → section → student (+guardian, enrollment)
 * fee group → fee type → fee master → student fee allocation.
 */
trait BuildsFeeFixtures
{
    protected function makeSchool(): School
    {
        return School::first() ?? School::create([
            'name' => 'Test School',
            'code' => 'TST-' . Str::random(4),
        ]);
    }

    protected function makeSession(?School $school = null): AcademicSession
    {
        $school ??= $this->makeSchool();

        return AcademicSession::firstOrCreate(
            ['school_id' => $school->id, 'name' => '2026-27'],
            ['is_current' => true]
        );
    }

    protected function makeClassWithSection(string $class = 'Class 5', string $section = 'A'): array
    {
        $school = $this->makeSchool();
        $schoolClass = SchoolClass::create(['school_id' => $school->id, 'name' => $class]);
        $sec = Section::create(['class_id' => $schoolClass->id, 'name' => $section]);

        return [$schoolClass, $sec];
    }

    protected function makeStudent(array $attrs = [], ?SchoolClass $class = null, ?Section $section = null): Student
    {
        $school = $this->makeSchool();
        $session = $this->makeSession($school);

        if (!$class || !$section) {
            [$class, $section] = $this->makeClassWithSection();
        }

        $student = Student::create(array_merge([
            'school_id' => $school->id,
            'admission_no' => 'ADM-' . Str::upper(Str::random(6)),
            'first_name' => 'Test',
            'last_name' => 'Student',
            'status' => 'active',
        ], $attrs));

        Guardian::create([
            'student_id' => $student->id,
            'father_name' => 'Test Parent',
            'father_phone' => '90000' . random_int(10000, 99999),
        ]);

        StudentEnrollment::create([
            'student_id' => $student->id,
            'session_id' => $session->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
        ]);

        return $student->fresh();
    }

    /**
     * Creates a fee group with one head per [name => amount] entry.
     *
     * @return array{0: FeeGroup, 1: \Illuminate\Support\Collection<int, FeeMaster>}
     */
    protected function makeFeeGroup(array $heads = ['Tuition Fee' => 10000], string $name = 'Term 1'): array
    {
        $school = $this->makeSchool();
        $session = $this->makeSession($school);
        $group = FeeGroup::create(['school_id' => $school->id, 'name' => $name]);

        $masters = collect();
        foreach ($heads as $headName => $amount) {
            $type = FeeType::create(['fee_group_id' => $group->id, 'name' => $headName]);
            $masters->push(FeeMaster::create([
                'school_id' => $school->id,
                'session_id' => $session->id,
                'fee_type_id' => $type->id,
                'amount' => $amount,
                'due_date' => now()->addMonth()->toDateString(),
            ]));
        }

        return [$group, $masters];
    }

    protected function allocate(Student $student, FeeMaster $master, float $discount = 0): StudentFeeAllocation
    {
        return StudentFeeAllocation::create([
            'student_id' => $student->id,
            'fee_master_id' => $master->id,
            'discount_amount' => $discount,
            'final_amount' => $master->amount - $discount,
            'status' => 'unpaid',
        ]);
    }

    protected function actingAsAdmin(): User
    {
        return $this->actingAsRole('SCHOOL_ADMIN');
    }

    protected function actingAsRole(string $role): User
    {
        $user = User::factory()->create([
            'email' => strtolower($role) . '+' . Str::random(5) . '@test.local',
            'role' => $role,
        ]);
        $this->actingAs($user);

        return $user;
    }
}
