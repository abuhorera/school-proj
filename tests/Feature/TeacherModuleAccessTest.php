<?php

namespace Tests\Feature;

use App\Models\PermissionPreset;
use App\Models\RoleModulePermission;
use App\Models\User;
use App\Models\UserModulePermission;
use App\Support\ModuleAccess;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Teacher role & module access: an admin grants modules per teacher, and the
 * teacher sees and reaches only those.
 */
class TeacherModuleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        ModuleAccess::flush();
    }

    private function teacher(array $attributes = []): User
    {
        return User::factory()->create($attributes + [
            'role' => 'TEACHER',
            'email' => 'teacher' . uniqid() . '@test.local',
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'SCHOOL_ADMIN',
            'email' => 'admin' . uniqid() . '@test.local',
        ]);
    }

    /** Give a teacher exactly these grants and nothing else. */
    private function grant(User $user, array $grants): User
    {
        ModuleAccess::saveUserMatrix($user, Modules::expandGrants($grants));

        return $user->fresh();
    }

    // ───────────────────────────── the registry ─────────────────────────────

    /** Every /school route must belong to a module, or no grant can gate it. */
    public function test_every_school_route_maps_to_a_module_or_is_deliberately_open()
    {
        $open = [];

        foreach (Route::getRoutes() as $route) {
            if (!str_starts_with($route->uri(), 'school/')) {
                continue;
            }
            if (Modules::moduleForRoute($route) === null) {
                $action = Modules::shortAction($route) ?: 'closure:' . $route->uri();
                // Admin-only governance screens are gated by their own permission
                // ability and unrestricted-role check, so they are not modules.
                if (!str_starts_with($action, 'TeacherAccessController@') && !str_starts_with($action, 'SettingsController@') && !str_starts_with($action, 'SystemUpdateController@')) {
                    $open[] = $action;
                }
            }
        }

        // The dashboard, the audit log and the management hub are open on
        // purpose (config/modules.php 'always_allowed'); nothing else may be.
        $this->assertEqualsCanonicalizing(
            ['DashboardController@index', 'AuditLogController@index', 'ManagementController@index'],
            array_values(array_unique($open)),
            'A /school route belongs to no module, so module grants cannot gate it.'
        );
    }

    /** Every controller pattern in the registry must point at a real method. */
    public function test_registry_patterns_point_at_real_controllers()
    {
        foreach (Modules::all() as $key => $module) {
            foreach ($module['controllers'] ?? [] as $pattern) {
                [$controller, $method] = explode('@', $pattern);
                $class = "App\\Http\\Controllers\\{$controller}";
                $this->assertTrue(class_exists($class), "{$key}: {$controller} does not exist");
                if (!str_contains($method, '*')) {
                    $this->assertTrue(method_exists($class, $method), "{$key}: {$pattern} does not exist");
                }
            }
        }
    }

    /** Presets may only name modules and actions that exist. */
    public function test_shipped_presets_only_grant_real_modules()
    {
        foreach (config('modules.presets') as $slug => $preset) {
            foreach ($preset['modules'] as $module => $actions) {
                $this->assertTrue(Modules::exists($module), "{$slug}: unknown module {$module}");
                foreach ($actions === '*' ? [] : (array) $actions as $action) {
                    $this->assertTrue(
                        Modules::supports($module, $action),
                        "{$slug}: {$module} has no '{$action}' action"
                    );
                }
            }
        }
    }

    public function test_the_http_verb_and_route_name_decide_the_action()
    {
        $this->assertSame('view', Modules::actionForRequest('GET', 'exams.index'));
        $this->assertSame('create', Modules::actionForRequest('POST', 'exams.store'));
        $this->assertSame('create', Modules::actionForRequest('POST', 'students.generate'));
        $this->assertSame('edit', Modules::actionForRequest('POST', 'exams.marks.save'));
        $this->assertSame('edit', Modules::actionForRequest('PUT', 'exams.update'));
        $this->assertSame('delete', Modules::actionForRequest('DELETE', 'exams.show'));
        $this->assertSame('delete', Modules::actionForRequest('POST', 'exams.destroy'));
    }

    // ───────────────────────── defaults and inheritance ─────────────────────

    public function test_an_untouched_install_keeps_the_academic_defaults()
    {
        $teacher = $this->teacher();

        $this->assertFalse($teacher->hasCustomModuleAccess());
        $this->assertTrue($teacher->allowsModule('students'));
        $this->assertTrue($teacher->allowsModule('exams'));
        $this->assertFalse($teacher->allowsModule('fees'));
        $this->assertFalse($teacher->allowsModule('hr'));
    }

    public function test_the_role_template_changes_every_inheriting_teacher()
    {
        $teacher = $this->teacher();
        $this->assertFalse($teacher->allowsModule('alumni'));

        ModuleAccess::saveRoleMatrix('TEACHER', Modules::expandGrants(['alumni' => ['view']]));
        ModuleAccess::flush();

        $teacher = $teacher->fresh();
        $this->assertTrue($teacher->allowsModule('alumni'));
        // The template replaces the defaults rather than adding to them.
        $this->assertFalse($teacher->allowsModule('students'));
    }

    public function test_a_teacher_with_custom_grants_ignores_the_role_template()
    {
        $teacher = $this->grant($this->teacher(), ['exams' => ['view']]);

        ModuleAccess::saveRoleMatrix('TEACHER', Modules::expandGrants(['alumni' => '*']));
        ModuleAccess::flush();

        $teacher = $teacher->fresh();
        $this->assertTrue($teacher->allowsModule('exams'));
        $this->assertFalse($teacher->allowsModule('alumni'));
    }

    public function test_admins_and_finance_staff_are_never_module_restricted()
    {
        foreach (['SUPERADMIN', 'SCHOOL_ADMIN', 'ACCOUNTANT', 'CASHIER'] as $role) {
            $user = User::factory()->create(['role' => $role, 'email' => strtolower($role) . '@test.local']);

            $this->assertFalse($user->isModuleManaged(), "{$role} should not be module-gated");
            $this->assertTrue($user->allowsModule('fees', 'delete'), "{$role} lost module access");
        }
    }

    // ───────────────────────────── enforcement ──────────────────────────────

    public function test_a_granted_module_opens_and_an_ungranted_one_is_refused()
    {
        $teacher = $this->grant($this->teacher(), ['exams' => ['view']]);
        $this->actingAs($teacher);

        $this->get(route('exams.index'))->assertOk();
        $this->get(route('students.index'))->assertForbidden();
        $this->get(route('alumni.index'))->assertForbidden();
    }

    public function test_view_only_access_refuses_writes_but_allows_reads()
    {
        $teacher = $this->grant($this->teacher(), ['academics' => ['view']]);
        $this->actingAs($teacher);

        $this->get(route('academics.classes'))->assertOk();
        $this->post(route('academics.classes.store'), ['name' => 'X'])->assertForbidden();
    }

    public function test_create_access_does_not_bring_delete_with_it()
    {
        $teacher = $this->grant($this->teacher(), ['academics' => ['view', 'create']]);
        $this->actingAs($teacher);

        $this->assertTrue($teacher->allowsModule('academics', 'create'));
        $this->assertFalse($teacher->allowsModule('academics', 'delete'));
    }

    public function test_a_teacher_with_nothing_granted_still_reaches_the_dashboard()
    {
        $teacher = $this->grant($this->teacher(), []);
        $this->actingAs($teacher);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('exams.index'))->assertForbidden();
    }

    public function test_the_refusal_names_the_module_and_what_is_missing()
    {
        $teacher = $this->grant($this->teacher(), ['academics' => ['view']]);
        $this->actingAs($teacher);

        $this->get(route('exams.index'))
            ->assertForbidden()
            ->assertSee('Offline Examinations is not part of your access', false);

        $this->post(route('academics.classes.store'), ['name' => 'X'])
            ->assertForbidden()
            ->assertSee('You can view Academics &amp; Timetable but not Create in it', false);
    }

    public function test_finance_rules_still_apply_on_top_of_a_module_grant()
    {
        // Granting the Finance module must not hand a teacher the till: the
        // role abilities in config/permissions.php are checked first.
        $teacher = $this->grant($this->teacher(), ['fees' => '*']);
        $this->actingAs($teacher);

        $this->get(route('fees.collect'))->assertForbidden();
    }

    // ──────────────────────────────── sidebar ───────────────────────────────

    public function test_the_sidebar_shows_only_granted_modules()
    {
        $teacher = $this->grant($this->teacher(), ['exams' => ['view'], 'study_center' => ['view']]);
        $this->actingAs($teacher);

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('id="menu-exams-parent"', false)
            ->assertSee('id="menu-study-center-parent"', false)
            ->assertDontSee('id="menu-students-parent"', false)
            ->assertDontSee('id="menu-alumni-parent"', false)
            ->assertDontSee('id="menu-fees-parent"', false)
            ->assertDontSee('Teacher Role &amp; Access', false);
    }

    public function test_the_sidebar_counts_what_the_teacher_actually_has()
    {
        $teacher = $this->grant($this->teacher(), ['exams' => ['view'], 'students' => ['view']]);
        $this->actingAs($teacher);

        $this->get(route('dashboard'))->assertOk()->assertSee('MANAGEMENT (2)', false);
    }

    public function test_a_teacher_with_no_modules_is_told_so_in_the_sidebar()
    {
        $this->actingAs($this->grant($this->teacher(), []));

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('No modules have been opened for your account yet', false);
    }

    public function test_quick_actions_follow_the_grants()
    {
        $this->actingAs($this->grant($this->teacher(), ['students' => ['view']]));

        // View on Students, but not Create, so "Add Student" must not be offered.
        $this->get(route('dashboard'))->assertOk()
            ->assertDontSee('>Add Student<', false)
            ->assertDontSee('>Add Staff<', false);

        $this->actingAs($this->grant($this->teacher(), ['students' => ['view', 'create']]));
        $this->get(route('dashboard'))->assertOk()->assertSee('>Add Student<', false);
    }

    public function test_an_admin_keeps_the_whole_sidebar()
    {
        $this->actingAs($this->admin());

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('id="menu-fees-parent"', false)
            ->assertSee('id="menu-students-parent"', false)
            ->assertSee('id="menu-alumni-parent"', false)
            ->assertSee('Teacher Role &amp; Access', false);
    }

    // ───────────────────────────── the admin screens ────────────────────────

    public function test_only_an_admin_can_open_the_access_screens()
    {
        $teacher = $this->teacher();

        $this->actingAs($teacher)->get(route('teacher-access.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('teacher-access.edit', $teacher))->assertForbidden();
        $this->actingAs($teacher)->get(route('teacher-access.role-defaults'))->assertForbidden();
        $this->actingAs($teacher)->get(route('teacher-access.presets'))->assertForbidden();

        $accountant = User::factory()->create(['role' => 'ACCOUNTANT', 'email' => 'acc@test.local']);
        $this->actingAs($accountant)->get(route('teacher-access.index'))->assertForbidden();
    }

    public function test_the_admin_screens_render()
    {
        $teacher = $this->teacher(['name' => 'Asha Verma']);
        $this->actingAs($this->admin());

        $this->get(route('teacher-access.index'))->assertOk()->assertSee('Asha Verma');
        $this->get(route('teacher-access.edit', $teacher))->assertOk()->assertSee('Offline Examinations');
        $this->get(route('teacher-access.role-defaults'))->assertOk()->assertSee('role template');
        $this->get(route('teacher-access.presets'))->assertOk()->assertSee('Class Teacher');
    }

    public function test_saving_the_grid_writes_the_grants_and_switches_to_custom()
    {
        $teacher = $this->teacher();
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->put(route('teacher-access.update', $teacher), [
            'modules' => [
                'exams' => ['view' => '1', 'create' => '1'],
                'hpc' => ['view' => '1'],
            ],
        ])->assertRedirect(route('teacher-access.edit', $teacher));

        ModuleAccess::flush();
        $teacher = $teacher->fresh();

        $this->assertTrue($teacher->hasCustomModuleAccess());
        $this->assertTrue($teacher->allowsModule('exams', 'create'));
        $this->assertTrue($teacher->allowsModule('hpc', 'view'));
        $this->assertFalse($teacher->allowsModule('hpc', 'create'));
        $this->assertFalse($teacher->allowsModule('students'));

        // Modules that grant nothing are not stored as empty rows.
        $this->assertSame(2, UserModulePermission::where('user_id', $teacher->id)->count());
        $this->assertEquals($admin->id, UserModulePermission::where('user_id', $teacher->id)->first()->granted_by);
    }

    public function test_a_write_grant_without_view_is_saved_with_view_switched_on()
    {
        $teacher = $this->teacher();
        $this->actingAs($this->admin());

        $this->put(route('teacher-access.update', $teacher), [
            'modules' => ['exams' => ['create' => '1']],
        ]);

        ModuleAccess::flush();
        $this->assertTrue($teacher->fresh()->allowsModule('exams', 'view'));
    }

    public function test_the_grid_cannot_grant_a_module_or_action_that_does_not_exist()
    {
        $teacher = $this->teacher();
        $this->actingAs($this->admin());

        $this->put(route('teacher-access.update', $teacher), [
            'modules' => [
                'not_a_module' => ['view' => '1'],
                'cctv' => ['view' => '1', 'delete' => '1'], // CCTV is view-only
            ],
        ]);

        ModuleAccess::flush();
        $teacher = $teacher->fresh();

        $this->assertSame(['cctv'], UserModulePermission::where('user_id', $teacher->id)->pluck('module')->all());
        $this->assertTrue($teacher->allowsModule('cctv', 'view'));
        $this->assertFalse($teacher->allowsModule('cctv', 'delete'));
    }

    public function test_resetting_hands_the_teacher_back_to_the_role_template()
    {
        $teacher = $this->grant($this->teacher(), ['alumni' => '*']);
        $this->actingAs($this->admin());

        $this->post(route('teacher-access.reset', $teacher))->assertRedirect();

        ModuleAccess::flush();
        $teacher = $teacher->fresh();

        $this->assertFalse($teacher->hasCustomModuleAccess());
        $this->assertSame(0, UserModulePermission::where('user_id', $teacher->id)->count());
        $this->assertTrue($teacher->allowsModule('students')); // back to the defaults
        $this->assertFalse($teacher->allowsModule('alumni'));
    }

    public function test_a_preset_can_be_applied_to_one_teacher()
    {
        $teacher = $this->teacher();
        $this->actingAs($this->admin());
        PermissionPreset::syncSystemPresets();

        $preset = PermissionPreset::where('slug', 'read_only')->sole();
        $this->post(route('teacher-access.apply-preset', $teacher), ['preset_id' => $preset->id])
            ->assertRedirect();

        ModuleAccess::flush();
        $teacher = $teacher->fresh();

        $this->assertTrue($teacher->allowsModule('students', 'view'));
        $this->assertFalse($teacher->allowsModule('students', 'edit'));
        $this->assertFalse($teacher->allowsModule('fees'));
    }

    public function test_a_preset_can_be_applied_to_many_teachers_at_once()
    {
        $a = $this->teacher();
        $b = $this->teacher();
        $this->actingAs($this->admin());
        PermissionPreset::syncSystemPresets();

        $preset = PermissionPreset::where('slug', 'exam_coordinator')->sole();

        $this->post(route('teacher-access.bulk-apply'), [
            'preset_id' => $preset->id,
            'user_ids' => [$a->id, $b->id],
        ])->assertRedirect(route('teacher-access.index'));

        ModuleAccess::flush();

        foreach ([$a, $b] as $user) {
            $user = $user->fresh();
            $this->assertTrue($user->hasCustomModuleAccess());
            $this->assertTrue($user->allowsModule('osm', 'delete'));
            $this->assertFalse($user->allowsModule('hr'));
        }
    }

    public function test_access_can_be_copied_from_another_teacher()
    {
        $source = $this->grant($this->teacher(), ['labs' => ['view', 'edit']]);
        $target = $this->teacher();
        $this->actingAs($this->admin());

        $this->post(route('teacher-access.copy-from', $target), ['source_id' => $source->id])
            ->assertRedirect();

        ModuleAccess::flush();
        $target = $target->fresh();

        $this->assertTrue($target->allowsModule('labs', 'edit'));
        $this->assertFalse($target->allowsModule('labs', 'delete'));
    }

    public function test_saving_the_role_template_stores_rows_for_the_role()
    {
        $this->actingAs($this->admin());

        $this->post(route('teacher-access.role-defaults.update'), [
            'role' => 'TEACHER',
            'modules' => ['library' => ['view' => '1', 'edit' => '1']],
        ])->assertRedirect();

        ModuleAccess::flush();

        $row = RoleModulePermission::where(['role' => 'TEACHER', 'module' => 'library'])->sole();
        $this->assertTrue($row->can_view);
        $this->assertTrue($row->can_edit);
        $this->assertFalse($row->can_delete);
        $this->assertTrue($this->teacher()->allowsModule('library', 'edit'));
    }

    public function test_a_custom_preset_can_be_created_and_deleted_but_not_a_shipped_one()
    {
        $this->actingAs($this->admin());
        PermissionPreset::syncSystemPresets();

        $this->post(route('teacher-access.presets.store'), [
            'name' => 'Primary Wing',
            'description' => 'Lower primary teachers',
            'modules' => ['students' => ['view' => '1']],
        ])->assertRedirect(route('teacher-access.presets'));

        $preset = PermissionPreset::where('slug', 'primary-wing')->sole();
        $this->assertSame(['students' => ['view']], $preset->modules);
        $this->assertFalse($preset->is_system);

        $this->delete(route('teacher-access.presets.destroy', $preset))->assertRedirect();
        $this->assertNull(PermissionPreset::find($preset->id));

        $shipped = PermissionPreset::where('slug', 'class_teacher')->sole();
        $this->delete(route('teacher-access.presets.destroy', $shipped))->assertStatus(422);
        $this->assertNotNull(PermissionPreset::find($shipped->id));
    }

    public function test_renaming_a_preset_keeps_its_modules()
    {
        $this->actingAs($this->admin());
        PermissionPreset::syncSystemPresets();

        $preset = PermissionPreset::where('slug', 'class_teacher')->sole();
        $before = $preset->modules;

        $this->put(route('teacher-access.presets.update', $preset), [
            'name' => 'Form Tutor',
            'description' => 'Renamed',
        ])->assertRedirect();

        $preset->refresh();
        $this->assertSame('Form Tutor', $preset->name);
        $this->assertSame($before, $preset->modules);
    }

    public function test_an_admin_account_cannot_be_edited_on_the_teacher_screens()
    {
        $otherAdmin = $this->admin();
        $this->actingAs($this->admin());

        $this->get(route('teacher-access.edit', $otherAdmin))->assertForbidden();
        $this->put(route('teacher-access.update', $otherAdmin), ['modules' => []])->assertForbidden();
    }

    // ───────────────────────────── suspension ───────────────────────────────

    public function test_a_suspended_account_cannot_sign_in()
    {
        $teacher = $this->teacher(['password' => bcrypt('secret-pass'), 'is_active' => false]);

        $this->post('/login', ['email' => $teacher->email, 'password' => 'secret-pass'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $teacher->forceFill(['is_active' => true])->save();

        $this->post('/login', ['email' => $teacher->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_an_admin_can_suspend_and_restore_a_teacher()
    {
        $teacher = $this->teacher();
        $this->actingAs($this->admin());

        $this->post(route('teacher-access.toggle-active', $teacher))->assertRedirect();
        $this->assertFalse($teacher->fresh()->is_active);

        $this->post(route('teacher-access.toggle-active', $teacher))->assertRedirect();
        $this->assertTrue($teacher->fresh()->is_active);
    }
}
