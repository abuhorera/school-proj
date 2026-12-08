<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ClassSubject;
use App\Models\Department;
use App\Models\Designation;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Models\PermissionPreset;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffLeave;
use App\Models\StaffLoan;
use App\Models\StaffPayslip;
use App\Models\StaffSalary;
use App\Models\SalaryTemplate;
use App\Models\Subject;
use App\Models\User;
use App\Support\ModuleAccess;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    /**
     * 1. Staff Directory
     */
    public function index(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $query = Staff::where('school_id', $schoolId);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('first_name', 'like', "%{$s}%")
                  ->orWhere('last_name', 'like', "%{$s}%")
                  ->orWhere('employee_id', 'like', "%{$s}%")
                  ->orWhere('designation', 'like', "%{$s}%");
            });
        }

        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $staff = $query->with(['salary', 'user'])->orderBy('employee_id')->paginate(15);
        $departments = Department::where('school_id', $schoolId)->orderBy('name')->get();
        $designations = Designation::where('school_id', $schoolId)->orderBy('name')->get();

        $totalStaff = Staff::where('school_id', $schoolId)->count();
        $activeStaff = Staff::where('school_id', $schoolId)->where('status', 'active')->count();

        return view('staff.index', compact('school', 'staff', 'departments', 'designations', 'totalStaff', 'activeStaff'));
    }

    /**
     * 2. Add New Staff Member Form
     */
    public function create()
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $departments = Department::where('school_id', $schoolId)->orderBy('name')->get();
        $designations = Designation::where('school_id', $schoolId)->orderBy('name')->get();
        $templates = SalaryTemplate::where('school_id', $schoolId)->orderBy('name')->get();

        $nextEmployeeId = 'EMP-' . str_pad(Staff::count() + 1, 3, '0', STR_PAD_LEFT);

        return view('staff.create', compact('school', 'departments', 'designations', 'templates', 'nextEmployeeId'));
    }

    /**
     * Store New Staff Member
     */
    public function store(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|unique:staff,employee_id',
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'designation' => 'required|string',
            'department' => 'required|string',
            'email' => 'required|email|max:191',
            'phone' => 'nullable|string|max:30',
            'basic_salary' => 'nullable|numeric',
            'create_login' => 'nullable|boolean',
            'portal_password' => 'nullable|string|min:6',
            'login_role' => 'nullable|in:TEACHER,ACCOUNTANT,CASHIER,SCHOOL_ADMIN',
        ]);

        $schoolId = 1;
        $userId = null;

        if ($request->boolean('create_login')) {
            $emailLower = strtolower(trim($request->email));
            $existingUser = User::whereRaw('LOWER(email) = ?', [$emailLower])->first();
            $loginRole = $request->input('login_role') ?: 'TEACHER';

            if (!$existingUser) {
                $newUser = User::create([
                    'name' => trim($request->first_name . ' ' . $request->last_name),
                    'email' => $emailLower,
                    'password' => Hash::make($request->input('portal_password') ?: 'password'),
                    'role' => $loginRole,
                    'school_id' => $schoolId,
                    'must_change_password' => true,
                    'is_active' => true,
                ]);
                $userId = $newUser->id;
            } elseif (strtoupper((string) $existingUser->role) === strtoupper($loginRole) && !Staff::where('user_id', $existingUser->id)->exists()) {
                $userId = $existingUser->id;
            } else {
                throw ValidationException::withMessages([
                    'email' => "The email '{$emailLower}' is already linked to another user or staff account.",
                ]);
            }
        }

        $staff = Staff::create([
            'school_id' => $schoolId,
            'user_id' => $userId,
            'employee_id' => $request->employee_id,
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'designation' => $request->designation,
            'department' => $request->department,
            // None of these may be guessed. The form used to fill in a qualification
            // of "B.Ed / Masters Degree" and a basic salary of ₹30,000 for anyone who
            // left them blank, which then drove payroll.
            'qualification' => $request->qualification ?: null,
            'joining_date' => $request->joining_date ?? Carbon::now()->toDateString(),
            'basic_salary' => $request->filled('basic_salary') ? (float) $request->basic_salary : 0,
            'status' => 'active',
        ]);

        // A compensation record is created only when a salary was actually entered.
        // It used to be created for every new member with ₹30,000 basic, allowances at
        // a flat 35% and deductions at 8% — none of them the school's figures — plus a
        // bank name of "State Bank of India" and an account number from
        // rand(100000000, 999999999). Fabricated bank details on a payroll record are
        // the kind of thing that gets paid out. Allowances and deductions start at zero
        // and are set on the Staff Salary screen, which already handles staff who have
        // no record yet.
        if ($request->filled('basic_salary')) {
            $basic = (float) $request->basic_salary;

            StaffSalary::create([
                'school_id' => $schoolId,
                'staff_id' => $staff->id,
                'salary_template_id' => $request->salary_template_id ?? null,
                'basic_salary' => $basic,
                'total_allowances' => 0,
                'total_deductions' => 0,
                'net_salary' => $basic,
                // Not a fact about the person but the school's disbursement method,
                // and the column is NOT NULL with this as its default.
                'payment_method' => $request->payment_method ?: 'Bank Transfer',
                'bank_name' => $request->bank_name ?: null,
                'bank_account_no' => $request->bank_account_no ?: null,
            ]);
        }

        return redirect()->route('staff.index')
            ->with('success', "Staff member '{$staff->first_name} {$staff->last_name}' (ID: {$staff->employee_id}) onboarded successfully!");
    }

    /**
     * Dedicated Teachers Roster (/school/teachers)
     */
    public function teachers(Request $request)
    {
        $school = School::first();
        $schoolId = (int) ($school?->id ?? 1);

        $teacherScope = function ($q) {
            $q->whereHas('user', fn ($uq) => $uq->where('role', 'TEACHER'))
                ->orWhereHas('inChargeSections')
                ->orWhereHas('classSubjects')
                ->orWhere('designation', 'like', '%Teacher%')
                ->orWhere('designation', 'like', '%Faculty%')
                ->orWhere('designation', 'like', '%PRT%')
                ->orWhere('designation', 'like', '%TGT%')
                ->orWhere('designation', 'like', '%PGT%')
                ->orWhere('designation', 'like', '%Lecturer%')
                ->orWhere('department', 'like', '%Academic%')
                ->orWhere('department', 'like', '%Teaching%');
        };

        $query = Staff::where('school_id', $schoolId)->where($teacherScope);

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('first_name', 'like', "%{$s}%")
                    ->orWhere('last_name', 'like', "%{$s}%")
                    ->orWhere('employee_id', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('designation', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('class_id')) {
            $cid = (int) $request->class_id;
            $query->where(function ($q) use ($cid) {
                $q->whereHas('inChargeSections', fn ($sq) => $sq->where('class_id', $cid))
                    ->orWhereHas('classSubjects', fn ($cq) => $cq->where('class_id', $cid));
            });
        }

        $teachers = $query->with([
            'user',
            'salary',
            'inChargeSections.schoolClass',
            'classSubjects.schoolClass',
            'classSubjects.section',
            'classSubjects.subject',
        ])->orderBy('employee_id')->paginate(15)->withQueryString();

        $allTeachersBase = Staff::where('school_id', $schoolId)->where($teacherScope);
        $totalTeachers = (clone $allTeachersBase)->count();
        $activeTeachers = (clone $allTeachersBase)->where('status', 'active')->count();
        $withLoginCount = (clone $allTeachersBase)->whereNotNull('user_id')->count();
        $classTeachersCount = (clone $allTeachersBase)->whereHas('inChargeSections')->count();
        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('numeric_level')->get();

        return view('staff.teachers', compact(
            'school',
            'teachers',
            'classes',
            'totalTeachers',
            'activeTeachers',
            'withLoginCount',
            'classTeachersCount'
        ));
    }

    /**
     * Dedicated Add Teacher Form (/school/teachers/create)
     */
    public function createTeacher()
    {
        $school = School::first();
        $schoolId = (int) ($school?->id ?? 1);

        PermissionPreset::syncSystemPresets();

        $departments = Department::where('school_id', $schoolId)->orderBy('name')->get();
        $designations = Designation::where('school_id', $schoolId)->orderBy('name')->get();
        $templates = SalaryTemplate::where('school_id', $schoolId)->orderBy('name')->get();
        $classes = SchoolClass::with('sections')->where('school_id', $schoolId)->orderBy('numeric_level')->get();
        $subjects = Subject::orderBy('name')->get();
        $presets = PermissionPreset::orderBy('name')->get();

        $nextTeacherId = 'TCH-' . str_pad(Staff::count() + 1, 3, '0', STR_PAD_LEFT);

        return view('staff.teachers_create', compact(
            'school',
            'departments',
            'designations',
            'templates',
            'classes',
            'subjects',
            'presets',
            'nextTeacherId'
        ));
    }

    /**
     * Store Dedicated Teacher with Login, Access Preset, Class Teacher & Subject Assignments
     */
    public function storeTeacher(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|string|max:50|unique:staff,employee_id',
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'email' => 'required|email|max:191',
            'phone' => 'nullable|string|max:30',
            'department' => 'required|string|max:100',
            'designation' => 'required|string|max:100',
            'qualification' => 'nullable|string|max:191',
            'joining_date' => 'nullable|date',
            'basic_salary' => 'nullable|numeric|min:0',
            'salary_template_id' => 'nullable|integer|exists:salary_templates,id',
            'create_login' => 'nullable|boolean',
            'portal_password' => 'nullable|string|min:6|max:100',
            'must_change_password' => 'nullable|boolean',
            'permission_preset_id' => 'nullable|integer|exists:permission_presets,id',
            'in_charge_section_id' => 'nullable|integer|exists:sections,id',
            'subject_assignments' => 'nullable|array',
            'subject_assignments.*.class_id' => 'nullable|integer|exists:classes,id',
            'subject_assignments.*.section_id' => 'nullable|integer|exists:sections,id',
            'subject_assignments.*.subject_id' => 'nullable|integer|exists:subjects,id',
        ]);

        $school = School::first();
        $schoolId = (int) ($school?->id ?? 1);
        $emailLower = strtolower(trim($validated['email']));

        if ($request->boolean('create_login')) {
            $existingUser = User::whereRaw('LOWER(email) = ?', [$emailLower])->first();
            if ($existingUser) {
                if (!$existingUser->isTeacher() || Staff::where('user_id', $existingUser->id)->exists()) {
                    throw ValidationException::withMessages([
                        'email' => "The email '{$emailLower}' is already linked to another user or staff account.",
                    ]);
                }
            }
        }

        $staff = DB::transaction(function () use ($request, $validated, $schoolId, $emailLower) {
            $userId = null;
            $createdUser = null;

            if ($request->boolean('create_login')) {
                $existingUser = User::whereRaw('LOWER(email) = ?', [$emailLower])->first();
                if ($existingUser) {
                    $userId = $existingUser->id;
                    $createdUser = $existingUser;
                } else {
                    $createdUser = User::create([
                        'name' => trim($validated['first_name'] . ' ' . ($validated['last_name'] ?? '')),
                        'email' => $emailLower,
                        'password' => Hash::make($validated['portal_password'] ?? 'password'),
                        'role' => 'TEACHER',
                        'school_id' => $schoolId,
                        'must_change_password' => $request->boolean('must_change_password', true),
                        'is_active' => true,
                    ]);
                    $userId = $createdUser->id;
                }

                if ($createdUser && !empty($validated['permission_preset_id'])) {
                    $preset = PermissionPreset::find($validated['permission_preset_id']);
                    if ($preset) {
                        ModuleAccess::saveUserMatrix($createdUser, $preset->matrix(), $request->user()?->id);
                    }
                }
            }

            $staff = Staff::create([
                'school_id' => $schoolId,
                'user_id' => $userId,
                'employee_id' => trim($validated['employee_id']),
                'first_name' => trim($validated['first_name']),
                'last_name' => ($validated['last_name'] ?? null) ?: null,
                'email' => $emailLower,
                'phone' => ($validated['phone'] ?? null) ?: null,
                'designation' => $validated['designation'],
                'department' => $validated['department'],
                'qualification' => ($validated['qualification'] ?? null) ?: null,
                'joining_date' => $validated['joining_date'] ?? Carbon::now()->toDateString(),
                'basic_salary' => $request->filled('basic_salary') ? (float) $validated['basic_salary'] : 0,
                'status' => 'active',
            ]);

            if ($request->filled('basic_salary')) {
                $basic = (float) $validated['basic_salary'];
                StaffSalary::create([
                    'school_id' => $schoolId,
                    'staff_id' => $staff->id,
                    'salary_template_id' => $validated['salary_template_id'] ?? null,
                    'basic_salary' => $basic,
                    'total_allowances' => 0,
                    'total_deductions' => 0,
                    'net_salary' => $basic,
                    'payment_method' => 'Bank Transfer',
                ]);
            }

            if (!empty($validated['in_charge_section_id'])) {
                Section::forSchool($schoolId)
                    ->where('id', (int) $validated['in_charge_section_id'])
                    ->update(['in_charge_teacher_id' => $staff->id]);
            }

            foreach ((array) ($validated['subject_assignments'] ?? []) as $row) {
                $cid = (int) ($row['class_id'] ?? 0);
                $subId = (int) ($row['subject_id'] ?? 0);
                $sid = !empty($row['section_id']) ? (int) $row['section_id'] : null;

                if ($cid > 0 && $subId > 0) {
                    ClassSubject::updateOrCreate(
                        [
                            'class_id' => $cid,
                            'section_id' => $sid,
                            'subject_id' => $subId,
                        ],
                        [
                            'school_id' => $schoolId,
                            'teacher_id' => $staff->id,
                        ]
                    );
                }
            }

            return $staff;
        });

        return redirect()->route('staff.teachers')
            ->with('success', "Teacher '{$staff->full_name}' (ID: {$staff->employee_id}) added successfully!");
    }

    /**
     * Edit Existing Staff & Link / Create Portal Login
     */
    public function edit($id)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();
        $member = Staff::with([
            'user',
            'inChargeSections.schoolClass',
            'classSubjects.schoolClass',
            'classSubjects.section',
            'classSubjects.subject',
        ])->findOrFail($id);
        $departments = Department::where('school_id', $schoolId)->orderBy('name')->get();
        $designations = Designation::where('school_id', $schoolId)->orderBy('name')->get();
        $classes = SchoolClass::with('sections')->where('school_id', $schoolId)->orderBy('numeric_level')->get();
        $subjects = Subject::orderBy('name')->get();

        return view('staff.edit', compact('school', 'member', 'departments', 'designations', 'classes', 'subjects'));
    }

    public function update(Request $request, $id)
    {
        $member = Staff::findOrFail($id);

        $validated = $request->validate([
            'employee_id' => 'required|unique:staff,employee_id,' . $member->id,
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'email' => 'required|email|max:191',
            'phone' => 'nullable|string|max:30',
            'designation' => 'required|string',
            'department' => 'required|string',
            'qualification' => 'nullable|string|max:191',
            'status' => 'required|in:active,inactive',
            'create_login' => 'nullable|boolean',
            'portal_password' => 'nullable|string|min:6',
            'account_active' => 'nullable|boolean',
            'in_charge_section_id' => 'nullable|integer|exists:sections,id',
            'add_class_id' => 'nullable|integer|exists:classes,id',
            'add_section_id' => 'nullable|integer|exists:sections,id',
            'add_subject_id' => 'nullable|integer|exists:subjects,id',
            'remove_class_subject_id' => 'nullable|integer|exists:class_subjects,id',
        ]);

        $userId = $member->user_id;
        $emailLower = strtolower(trim($validated['email']));
        $fullName = trim($validated['first_name'] . ' ' . ($validated['last_name'] ?? ''));

        if ($request->boolean('create_login') && !$userId) {
            $existingUser = User::whereRaw('LOWER(email) = ?', [$emailLower])->first();
            if (!$existingUser) {
                $newUser = User::create([
                    'name' => $fullName,
                    'email' => $emailLower,
                    'password' => Hash::make($request->input('portal_password') ?: 'password'),
                    'role' => 'TEACHER',
                    'school_id' => $member->school_id ?? 1,
                    'must_change_password' => true,
                    'is_active' => true,
                ]);
                $userId = $newUser->id;
            } elseif ($existingUser->isTeacher() && !Staff::where('user_id', $existingUser->id)->where('id', '!=', $member->id)->exists()) {
                $userId = $existingUser->id;
            } else {
                throw ValidationException::withMessages([
                    'email' => "The email '{$emailLower}' is already linked to another user account.",
                ]);
            }
        } elseif ($userId) {
            $linkedUser = User::find($userId);
            if ($linkedUser) {
                if (strtolower((string) $linkedUser->email) !== $emailLower) {
                    $conflict = User::whereRaw('LOWER(email) = ?', [$emailLower])
                        ->where('id', '!=', $linkedUser->id)
                        ->exists();
                    if ($conflict) {
                        throw ValidationException::withMessages([
                            'email' => "The email '{$emailLower}' is already used by another user account.",
                        ]);
                    }
                }

                $userUpdates = [
                    'email' => $emailLower,
                    'name' => $fullName,
                ];
                if ($request->filled('portal_password') && $linkedUser->isTeacher()) {
                    $userUpdates['password'] = Hash::make($request->input('portal_password'));
                }
                if ($request->boolean('manage_account')) {
                    $userUpdates['is_active'] = $request->boolean('account_active');
                }
                $linkedUser->update($userUpdates);
            }
        }

        $member->update([
            'user_id' => $userId,
            'employee_id' => $validated['employee_id'],
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'] ?? null,
            'email' => $emailLower,
            'phone' => $validated['phone'] ?? null,
            'designation' => $validated['designation'],
            'department' => $validated['department'],
            'qualification' => ($validated['qualification'] ?? null) ?: null,
            'status' => $validated['status'],
        ]);

        if ($request->boolean('manage_assignments')) {
            $schoolId = (int) ($member->school_id ?? 1);
            $newSecId = !empty($validated['in_charge_section_id']) ? (int) $validated['in_charge_section_id'] : null;

            Section::forSchool($schoolId)
                ->where('in_charge_teacher_id', $member->id)
                ->when($newSecId, fn ($q) => $q->where('id', '!=', $newSecId))
                ->update(['in_charge_teacher_id' => null]);

            if ($newSecId) {
                Section::forSchool($schoolId)
                    ->where('id', $newSecId)
                    ->update(['in_charge_teacher_id' => $member->id]);
            }

            if (!empty($validated['remove_class_subject_id'])) {
                ClassSubject::where('id', (int) $validated['remove_class_subject_id'])
                    ->where('teacher_id', $member->id)
                    ->update(['teacher_id' => null]);
            }

            if (!empty($validated['add_class_id']) && !empty($validated['add_subject_id'])) {
                ClassSubject::updateOrCreate(
                    [
                        'class_id' => (int) $validated['add_class_id'],
                        'section_id' => !empty($validated['add_section_id']) ? (int) $validated['add_section_id'] : null,
                        'subject_id' => (int) $validated['add_subject_id'],
                    ],
                    [
                        'school_id' => $schoolId,
                        'teacher_id' => $member->id,
                    ]
                );
            }
        }

        return redirect()->route('staff.index')->with('success', "Staff member '{$member->full_name}' updated successfully.");
    }

    /**
     * 3. Staff Attendance Register
     */
    public function attendance(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $date = $request->get('date', Carbon::now()->toDateString());
        $dept = $request->get('department');

        $departments = Department::where('school_id', $schoolId)->orderBy('name')->get();

        $staffList = Staff::where('school_id', $schoolId)
            ->where('status', 'active')
            ->when($dept, function ($q) use ($dept) {
                $q->where('department', $dept);
            })
            ->orderBy('employee_id')
            ->get();

        // Load attendances for this date
        $attendances = StaffAttendance::where('school_id', $schoolId)
            ->where('date', $date)
            ->get()
            ->keyBy('staff_id');

        return view('staff.attendance', compact('school', 'date', 'dept', 'departments', 'staffList', 'attendances'));
    }

    /**
     * Store Staff Daily Attendance
     */
    public function storeAttendance(Request $request)
    {
        $date = $request->input('date', Carbon::now()->toDateString());
        $attendanceData = $request->input('attendance', []);
        $schoolId = 1;

        foreach ($attendanceData as $staffId => $val) {
            if (is_array($val)) {
                $status = $val['status'] ?? 'P';
                $inTime = $val['in_time'] ?? (in_array($status, ['P', 'L']) ? '08:30:00' : null);
                $outTime = $val['out_time'] ?? (in_array($status, ['P', 'L']) ? '15:30:00' : null);
                $remarks = $val['remarks'] ?? ($status == 'L' ? 'Late arrival' : null);
            } else {
                $status = (string)$val;
                $inTime = in_array($status, ['P', 'L']) ? '08:30:00' : null;
                $outTime = in_array($status, ['P', 'L']) ? '15:30:00' : null;
                $remarks = $status == 'L' ? 'Late arrival' : null;
            }

            StaffAttendance::updateOrCreate(
                [
                    'school_id' => $schoolId,
                    'staff_id' => $staffId,
                    'date' => $date,
                ],
                [
                    'status' => $status,
                    'in_time' => $inTime,
                    'out_time' => $outTime,
                    'remarks' => $remarks,
                ]
            );
        }

        return redirect()->back()->with('success', "Staff attendance for {$date} saved successfully!");
    }

    /**
     * 4. Monthly Payroll Runs
     */
    public function payroll(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $payrolls = Payroll::where('school_id', $schoolId)
            ->withCount('payslips')
            ->latest()
            ->get();

        $staffCount = Staff::where('school_id', $schoolId)->where('status', 'active')->count();

        return view('staff.payroll', compact('school', 'payrolls', 'staffCount'));
    }

    /**
     * Generate Monthly Payroll
     */
    public function generatePayroll(Request $request)
    {
        $validated = $request->validate([
            'month' => 'required|string',
            'year' => 'required|integer',
        ]);

        $monthYear = "{$validated['month']} {$validated['year']}";
        $schoolId = 1;

        $staffMembers = Staff::where('school_id', $schoolId)
            ->where('status', 'active')
            ->with('salary')
            ->get();

        $totalBasic = 0;
        $totalAllowances = 0;
        $totalDeductions = 0;
        $netTotal = 0;

        foreach ($staffMembers as $st) {
            $sal = $st->salary;
            $basic = $sal ? $sal->basic_salary : 35000;
            $allw = $sal ? $sal->total_allowances : 12000;
            $ded = $sal ? $sal->total_deductions : 2500;

            $totalBasic += $basic;
            $totalAllowances += $allw;
            $totalDeductions += $ded;
            $netTotal += ($basic + $allw - $ded);
        }

        $payroll = Payroll::create([
            'school_id' => $schoolId,
            'month_year' => $monthYear,
            'total_staff' => $staffMembers->count(),
            'gross_amount' => $totalBasic + $totalAllowances,
            'total_deductions' => $totalDeductions,
            'net_total' => $netTotal,
            'status' => 'Generated',
            'payment_date' => Carbon::now()->toDateString(),
        ]);

        foreach ($staffMembers as $st) {
            $sal = $st->salary;
            $basic = $sal ? $sal->basic_salary : 35000;
            $allw = $sal ? $sal->total_allowances : 12000;
            $ded = $sal ? $sal->total_deductions : 2500;

            StaffPayslip::create([
                'school_id' => $schoolId,
                'payroll_id' => $payroll->id,
                'staff_id' => $st->id,
                'basic_salary' => $basic,
                'allowances' => $allw,
                'deductions' => $ded,
                'net_salary' => $basic + $allw - $ded,
                'status' => 'Generated',
            ]);
        }

        return redirect()->back()->with('success', "Monthly payroll for {$monthYear} generated! {$staffMembers->count()} payslips created.");
    }

    /**
     * Mark Payroll Disbursed
     */
    public function togglePayrollStatus($id)
    {
        $payroll = Payroll::findOrFail($id);
        $newStatus = $payroll->status == 'Generated' ? 'Disbursed' : 'Generated';
        $payroll->update([
            'status' => $newStatus,
            'payment_date' => Carbon::now()->toDateString(),
        ]);

        $payroll->payslips()->update(['status' => $newStatus == 'Disbursed' ? 'Paid' : 'Generated']);

        return redirect()->back()->with('success', "Payroll status updated to '{$newStatus}'.");
    }

    /**
     * 5. Set Salary (Staff Individual Compensation)
     */
    public function staffSalary(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $dept = $request->get('department');
        $departments = Department::where('school_id', $schoolId)->orderBy('name')->get();
        $templates = SalaryTemplate::where('school_id', $schoolId)->orderBy('name')->get();

        $staff = Staff::where('school_id', $schoolId)
            ->when($dept, function ($q) use ($dept) { $q->where('department', $dept); })
            ->with(['salary.template'])
            ->orderBy('employee_id')
            ->get();

        return view('staff.salary', compact('school', 'staff', 'departments', 'templates', 'dept'));
    }

    /**
     * Update Staff Salary
     */
    public function updateStaffSalary(Request $request, $id)
    {
        $validated = $request->validate([
            'basic_salary' => 'required|numeric|min:0',
            'total_allowances' => 'nullable|numeric|min:0',
            'total_deductions' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string',
            'bank_account_no' => 'nullable|string',
            'bank_name' => 'nullable|string',
        ]);

        $basic = $validated['basic_salary'];
        $allw = $validated['total_allowances'] ?? 0;
        $ded = $validated['total_deductions'] ?? 0;
        $net = $basic + $allw - $ded;

        StaffSalary::updateOrCreate(
            ['staff_id' => $id],
            [
                'school_id' => 1,
                'basic_salary' => $basic,
                'total_allowances' => $allw,
                'total_deductions' => $ded,
                'net_salary' => $net,
                'payment_method' => $validated['payment_method'] ?? 'Bank Transfer',
                'bank_account_no' => $validated['bank_account_no'] ?? null,
                // Was 'State Bank of India' when left blank: an invented bank for a
                // real payroll record.
                'bank_name' => $validated['bank_name'] ?? null,
            ]
        );

        return redirect()->back()->with('success', "Compensation configuration updated successfully!");
    }

    /**
     * 6. Salary Templates Master
     */
    public function salaryTemplates(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $templates = SalaryTemplate::where('school_id', $schoolId)
            ->withCount('staffSalaries')
            ->latest()
            ->get();

        return view('staff.salary_templates', compact('school', 'templates'));
    }

    public function storeSalaryTemplate(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'basic_salary' => 'required|numeric|min:1',
            'hra' => 'nullable|numeric|min:0',
            'da' => 'nullable|numeric|min:0',
            'conveyance' => 'nullable|numeric|min:0',
            'medical_allowance' => 'nullable|numeric|min:0',
            'epf_deduction' => 'nullable|numeric|min:0',
            'esi_deduction' => 'nullable|numeric|min:0',
            'professional_tax' => 'nullable|numeric|min:0',
        ]);

        $basic = $validated['basic_salary'];
        $allw = ($validated['hra'] ?? 0) + ($validated['da'] ?? 0) + ($validated['conveyance'] ?? 0) + ($validated['medical_allowance'] ?? 0);
        $ded = ($validated['epf_deduction'] ?? 0) + ($validated['esi_deduction'] ?? 0) + ($validated['professional_tax'] ?? 0);
        $net = $basic + $allw - $ded;

        SalaryTemplate::create(array_merge($validated, [
            'school_id' => 1,
            'net_salary' => $net,
        ]));

        return redirect()->back()->with('success', "Salary structure template '{$validated['name']}' created!");
    }

    public function destroySalaryTemplate($id)
    {
        $tpl = SalaryTemplate::findOrFail($id);
        $name = $tpl->name;
        $tpl->delete();

        return redirect()->back()->with('success', "Salary template '{$name}' deleted.");
    }

    /**
     * 7. Approve Leave Workflow
     */
    public function approveLeave(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $status = $request->get('status');
        $leaves = StaffLeave::where('school_id', $schoolId)
            ->when($status, function ($q) use ($status) { $q->where('status', $status); })
            ->with(['staff', 'leaveType'])
            ->latest()
            ->get();

        return view('staff.approve_leave', compact('school', 'leaves', 'status'));
    }

    public function updateLeaveStatus(Request $request, $id)
    {
        $leave = StaffLeave::findOrFail($id);
        $validated = $request->validate([
            'status' => 'required|in:Approved,Rejected,Pending',
            'admin_remarks' => 'nullable|string',
        ]);

        $leave->update($validated);

        return redirect()->back()->with('success', "Leave application status updated to '{$validated['status']}'.");
    }

    /**
     * 8. Leave Types Master
     */
    public function leaveTypes(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $leaveTypes = LeaveType::where('school_id', $schoolId)
            ->withCount('leaves')
            ->latest()
            ->get();

        return view('staff.leave_types', compact('school', 'leaveTypes'));
    }

    public function storeLeaveType(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'type' => 'required|string|in:Paid,Unpaid',
            'yearly_quota' => 'required|integer|min:1',
            'accrual_frequency' => 'nullable|string',
            'carry_forward' => 'nullable|boolean',
            'description' => 'nullable|string',
        ]);

        LeaveType::create([
            'school_id' => 1,
            'name' => $validated['name'],
            'type' => $validated['type'],
            'yearly_quota' => $validated['yearly_quota'],
            'accrual_frequency' => $validated['accrual_frequency'] ?? 'Yearly',
            'carry_forward' => $request->has('carry_forward'),
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->back()->with('success', "Leave type '{$validated['name']}' saved successfully!");
    }

    public function destroyLeaveType($id)
    {
        $lt = LeaveType::findOrFail($id);
        $name = $lt->name;
        $lt->delete();

        return redirect()->back()->with('success', "Leave type '{$name}' deleted.");
    }

    /**
     * 9. Departments Catalog
     */
    public function departments(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $departments = Department::where('school_id', $schoolId)
            ->withCount('staff')
            ->latest()
            ->get();

        return view('staff.departments', compact('school', 'departments'));
    }

    public function storeDepartment(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
        ]);

        Department::create([
            'school_id' => 1,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->back()->with('success', "Department '{$validated['name']}' added successfully!");
    }

    public function destroyDepartment($id)
    {
        $dept = Department::findOrFail($id);
        $name = $dept->name;
        $dept->delete();

        return redirect()->back()->with('success', "Department '{$name}' removed.");
    }

    /**
     * 10. Designations Catalog
     */
    public function designations(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $designations = Designation::where('school_id', $schoolId)
            ->withCount('staff')
            ->latest()
            ->get();

        return view('staff.designations', compact('school', 'designations'));
    }

    public function storeDesignation(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'description' => 'nullable|string',
        ]);

        Designation::create([
            'school_id' => 1,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->back()->with('success', "Designation '{$validated['name']}' added successfully!");
    }

    public function destroyDesignation($id)
    {
        $desig = Designation::findOrFail($id);
        $name = $desig->name;
        $desig->delete();

        return redirect()->back()->with('success', "Designation '{$name}' removed.");
    }

    /**
     * 11. Manage Staff Loans
     */
    public function loans(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $staffList = Staff::where('school_id', $schoolId)->where('status', 'active')->orderBy('first_name')->get();

        $loans = StaffLoan::where('school_id', $schoolId)
            ->with('staff')
            ->latest()
            ->get();

        return view('staff.loans', compact('school', 'staffList', 'loans'));
    }

    public function storeLoan(Request $request)
    {
        $validated = $request->validate([
            'staff_id' => 'required|integer',
            'loan_amount' => 'required|numeric|min:1000',
            'term_months' => 'required|integer|min:1',
            'reason' => 'nullable|string',
        ]);

        $amount = $validated['loan_amount'];
        $months = $validated['term_months'];
        $emi = round($amount / $months, 2);

        StaffLoan::create([
            'school_id' => 1,
            'staff_id' => $validated['staff_id'],
            'loan_amount' => $amount,
            'term_months' => $months,
            'monthly_emi' => $emi,
            'amount_repaid' => 0.00,
            'remaining_balance' => $amount,
            'disbursed_date' => Carbon::now()->toDateString(),
            'status' => 'Approved',
            'reason' => $validated['reason'] ?? 'Staff personal assistance advance',
        ]);

        return redirect()->back()->with('success', "Staff loan of ₹{$amount} approved with monthly EMI of ₹{$emi}!");
    }

    public function repayLoan(Request $request, $id)
    {
        $loan = StaffLoan::findOrFail($id);
        $repayAmount = $request->input('amount', $loan->monthly_emi);

        $newRepaid = min($loan->loan_amount, $loan->amount_repaid + $repayAmount);
        $newBalance = max(0, $loan->loan_amount - $newRepaid);
        $newStatus = $newBalance == 0 ? 'Repaid' : 'Disbursed';

        $loan->update([
            'amount_repaid' => $newRepaid,
            'remaining_balance' => $newBalance,
            'status' => $newStatus,
        ]);

        return redirect()->back()->with('success', "Loan installment of ₹{$repayAmount} recorded! Remaining balance: ₹{$newBalance}");
    }

    /**
     * 12. Staff ID Cards
     */
    public function idCards(Request $request)
    {
        $schoolId = 1;
        $school = School::find($schoolId) ?? School::first();

        $dept = $request->get('department');
        $departments = Department::where('school_id', $schoolId)->orderBy('name')->get();

        $staff = Staff::where('school_id', $schoolId)
            ->where('status', 'active')
            ->when($dept, function ($q) use ($dept) { $q->where('department', $dept); })
            ->orderBy('employee_id')
            ->get();

        return view('staff.id_cards', compact('school', 'staff', 'departments', 'dept'));
    }
}
