<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\PermissionPreset;
use App\Models\Staff;
use App\Models\StaffSalary;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class DedicatedTeacherOnboardingTest extends TestCase
{
    use RefreshDatabase;
    use BuildsFeeFixtures;

    public function test_admin_can_open_teachers_roster_and_add_teacher_form()
    {
        $this->makeSchool();
        $this->actingAsAdmin();

        $this->get(route('staff.teachers'))
            ->assertOk()
            ->assertSee('Teachers &amp; Faculty Directory', false)
            ->assertSee('Add Teacher');

        $this->get(route('staff.teachers.create'))
            ->assertOk()
            ->assertSee('Add New Teacher')
            ->assertSee('Assign as Class Teacher')
            ->assertSee('Module Access Preset');
    }

    public function test_admin_can_onboard_teacher_with_login_preset_class_teacher_and_subjects()
    {
        $school = $this->makeSchool();
        $admin = $this->actingAsAdmin();
        [$class, $section] = $this->makeClassWithSection('Class 6', 'B');
        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Physics', 'code' => 'PHY-6']);

        PermissionPreset::syncSystemPresets();
        $preset = PermissionPreset::first();

        $response = $this->post(route('staff.teachers.store'), [
            'employee_id' => 'TCH-101',
            'first_name' => 'Sunita',
            'last_name' => 'Verma',
            'email' => 'sunita.verma@school.test',
            'phone' => '9876543210',
            'department' => 'Academics',
            'designation' => 'PGT Physics',
            'qualification' => 'M.Sc., B.Ed.',
            'create_login' => 1,
            'portal_password' => 'TeachPass@123',
            'must_change_password' => 0,
            'permission_preset_id' => $preset?->id,
            'in_charge_section_id' => $section->id,
            'subject_assignments' => [
                [
                    'class_id' => $class->id,
                    'section_id' => $section->id,
                    'subject_id' => $subject->id,
                ],
            ],
        ]);

        $response->assertRedirect(route('staff.teachers'));

        $staff = Staff::where('employee_id', 'TCH-101')->firstOrFail();
        $this->assertNotNull($staff->user_id);

        $teacherUser = User::findOrFail($staff->user_id);
        $this->assertSame('TEACHER', $teacherUser->role_key);
        $this->assertTrue(Hash::check('TeachPass@123', $teacherUser->password));
        $this->assertFalse((bool) $teacherUser->must_change_password);

        // No salary fabricated when basic_salary was omitted
        $this->assertSame(0, StaffSalary::where('staff_id', $staff->id)->count());

        // Class teacher and subject assignments persisted
        $this->assertSame($staff->id, (int) $section->fresh()->in_charge_teacher_id);
        $this->assertDatabaseHas('class_subjects', [
            'class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'teacher_id' => $staff->id,
        ]);

        // Teachers roster displays teacher, class teacher badge, and subject
        $this->get(route('staff.teachers'))
            ->assertOk()
            ->assertSee('Sunita Verma')
            ->assertSee('Class Teacher: Class 6 - B')
            ->assertSee('Physics');
    }

    public function test_teachers_roster_excludes_non_teaching_staff_and_staff_form_supports_login_role()
    {
        $school = $this->makeSchool();
        $this->actingAsAdmin();

        // Add non-teaching accountant via general staff form with explicit login_role
        $this->post(route('staff.store'), [
            'employee_id' => 'ACC-001',
            'first_name' => 'Rakesh',
            'last_name' => 'Gupta',
            'email' => 'rakesh.acc@school.test',
            'department' => 'Accounts',
            'designation' => 'Senior Accountant',
            'create_login' => 1,
            'login_role' => 'ACCOUNTANT',
            'portal_password' => 'AccPass@123',
        ])->assertRedirect(route('staff.index'));

        $accStaff = Staff::where('employee_id', 'ACC-001')->firstOrFail();
        $this->assertSame('ACCOUNTANT', User::findOrFail($accStaff->user_id)->role_key);

        // Consume flash on Staff Directory (where Rakesh Gupta appears)
        $this->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Rakesh Gupta');

        // Non-teaching staff should not appear on Teachers Roster
        $teachersRes = $this->get(route('staff.teachers'))
            ->assertOk()
            ->assertDontSee('Rakesh Gupta');
        $this->assertSame(0, $teachersRes->viewData('teachers')->total());
    }

    public function test_add_teacher_rejects_email_already_used_by_non_teacher_user()
    {
        $this->makeSchool();
        $this->actingAsAdmin();

        User::factory()->create(['email' => 'cashier@school.test', 'role' => 'CASHIER']);

        $this->from(route('staff.teachers.create'))
            ->post(route('staff.teachers.store'), [
                'employee_id' => 'TCH-999',
                'first_name' => 'Meena',
                'email' => 'cashier@school.test',
                'department' => 'Academics',
                'designation' => 'Teacher',
                'create_login' => 1,
                'portal_password' => 'TeachPass@123',
            ])
            ->assertRedirect(route('staff.teachers.create'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('staff', ['employee_id' => 'TCH-999']);
    }

    public function test_accountant_and_cashier_cannot_access_hr_teacher_onboarding_and_edit_syncs_assignments()
    {
        $school = $this->makeSchool();
        $accountant = User::factory()->create(['role' => 'ACCOUNTANT', 'school_id' => $school->id]);
        $cashier = User::factory()->create(['role' => 'CASHIER', 'school_id' => $school->id]);

        $this->actingAs($accountant)->get(route('staff.teachers'))->assertForbidden();
        $this->actingAs($accountant)->get(route('staff.teachers.create'))->assertForbidden();
        $this->actingAs($cashier)->post(route('staff.teachers.store'), [])->assertForbidden();
        $this->actingAs($accountant)->get(route('staff.payroll'))->assertOk();

        // Admin creates teacher and edits email, status, class teacher & subject
        $admin = $this->actingAsAdmin();
        [$class, $sec] = $this->makeClassWithSection('Class 7', 'A');
        $subject = Subject::create(['school_id' => $school->id, 'name' => 'Chemistry', 'code' => 'CHM-7']);

        $this->post(route('staff.teachers.store'), [
            'employee_id' => 'TCH-EDIT-1',
            'first_name' => 'Priya',
            'email' => 'priya.old@school.test',
            'department' => 'Academics',
            'designation' => 'Teacher',
            'create_login' => 1,
            'portal_password' => 'Pass@123',
        ])->assertRedirect(route('staff.teachers'));

        $staff = Staff::where('employee_id', 'TCH-EDIT-1')->firstOrFail();

        $this->post(route('staff.update', $staff->id), [
            'employee_id' => 'TCH-EDIT-1',
            'first_name' => 'Priya',
            'last_name' => 'Nair',
            'email' => 'priya.new@school.test',
            'department' => 'Academics',
            'designation' => 'Senior Teacher',
            'status' => 'active',
            'manage_account' => 1,
            'account_active' => 0,
            'manage_assignments' => 1,
            'in_charge_section_id' => $sec->id,
            'add_class_id' => $class->id,
            'add_section_id' => $sec->id,
            'add_subject_id' => $subject->id,
        ])->assertRedirect(route('staff.index'));

        $linked = User::findOrFail($staff->user_id);
        $this->assertSame('priya.new@school.test', $linked->email);
        $this->assertFalse((bool) $linked->is_active);
        $this->assertSame($staff->id, (int) $sec->fresh()->in_charge_teacher_id);
        $this->assertDatabaseHas('class_subjects', [
            'class_id' => $class->id,
            'section_id' => $sec->id,
            'subject_id' => $subject->id,
            'teacher_id' => $staff->id,
        ]);
    }
}
