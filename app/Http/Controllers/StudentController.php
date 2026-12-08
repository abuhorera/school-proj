<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\School;
use App\Models\Student;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\AcademicSession;
use App\Models\StudentEnrollment;
use App\Models\StudentHouse;
use App\Models\StudentCategory;
use App\Models\StudentBehavior;
use App\Models\StudentExit;
use App\Models\Attendance;
use App\Models\StudentDocument;
use App\Models\CertificateTemplate;
use App\Models\IssuedCertificate;
use App\Support\CertificateRenderer;
use App\Support\IdCard;
use Illuminate\Validation\Rule;
use App\Models\StudentLeaveRequest;
use App\Models\StudentProfileUpdateRequest;
use App\Models\StudyHomeworkSubmission;
use Carbon\CarbonPeriod;
use App\Models\FeeGroup;
use App\Models\FeeHead;
use App\Models\FeeType;
use App\Models\FeeMaster;
use App\Models\StudentFeeAllocation;
use App\Services\Fees\FeeStructureService;
use App\Services\Fees\FeeLedger;
use App\Services\Students\AdmissionNumberGenerator;
use App\Services\Students\StudentImageService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\User;

class StudentController extends Controller
{
    // =========================================================================
    // 1. STUDENT DASHBOARD (/school/student-dashboard)
    // =========================================================================
    public function dashboard()
    {
        $school = School::first();
        $totalStudents = Student::count();
        $activeStudents = Student::where('status', 'active')->count();
        $boysCount = Student::where('gender', 'male')->count();
        $girlsCount = Student::where('gender', 'female')->count();
        $sessionTotal = $totalStudents;
        $currentSessionName = \App\Models\AcademicSession::currentName();

        // Class-wise strength
        $classes = SchoolClass::withCount('enrollments')->get();
        $houses = StudentHouse::withCount('students')->get();
        $categories = StudentCategory::withCount('students')->get();
        $recentStudents = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section'])
            ->orderBy('id', 'desc')->take(6)->get();

        // Share of students actually allocated to a house, for the "House Mentor Sync"
        // line that used to read a flat "100% Assigned".
        $housedCount = Student::where('status', 'active')->whereNotNull('house_id')->count();
        $housedPercent = $activeStudents > 0 ? (int) round(($housedCount / $activeStudents) * 100) : null;

        return view('students.dashboard', compact(
            'school', 'totalStudents', 'activeStudents', 'boysCount', 'girlsCount',
            'sessionTotal', 'classes', 'houses', 'categories', 'recentStudents',
            'currentSessionName', 'housedCount', 'housedPercent'
        ));
    }

    // =========================================================================
    // 2. STUDENT LIST / DIRECTORY (/school/students)
    // =========================================================================
    public function index(Request $request)
    {
        $school = School::first();
        $classes = SchoolClass::with('sections')->get();
        $houses = StudentHouse::all();
        $categories = StudentCategory::all();

        $query = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'house', 'category', 'feeAllocations', 'feePayments']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('first_name', 'like', "%{$s}%")
                  ->orWhere('last_name', 'like', "%{$s}%")
                  ->orWhere('admission_no', 'like', "%{$s}%")
                  ->orWhere('roll_no', 'like', "%{$s}%");
            });
        }

        if ($request->filled('class_id')) {
            $query->whereHas('latestEnrollment', function ($q) use ($request) {
                $q->where('class_id', $request->class_id);
            });
        }

        if ($request->filled('house_id')) {
            $query->where('house_id', $request->house_id);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $students = $query->orderBy('admission_no', 'asc')->paginate(15);
        $totalCount = Student::count();

        return view('students.index', compact('students', 'classes', 'houses', 'categories', 'school', 'totalCount'));
    }

    // =========================================================================
    // 3. STUDENT ADMISSION (/school/students/create)
    // =========================================================================
    public function create()
    {
        $school = School::first();
        $classes = SchoolClass::with('sections')->get();
        $houses = StudentHouse::all();
        $categories = StudentCategory::all();
        $currentSession = AcademicSession::where('is_current', true)->first();
        $sessionId = $currentSession?->id ?? AcademicSession::first()?->id ?? 1;

        $feeGroups = FeeGroup::with(['session', 'feeTypes.feeMasters.schoolClass'])
            ->where(function($q) use ($sessionId) {
                $q->where('session_id', $sessionId)
                  ->orWhereNull('session_id');
            })
            ->orderBy('name')
            ->get();

        $nextAdmissionNo = $this->generateNextAdmissionNumber();

        return view('students.create', compact('classes', 'houses', 'categories', 'school', 'nextAdmissionNo', 'feeGroups', 'currentSession'));
    }

    private function generateNextAdmissionNumber(): string
    {
        return app(AdmissionNumberGenerator::class)->preview();
    }

    public function generateNumbers(Request $request)
    {
        $type = $request->input('type', 'admission');

        if ($type === 'admission') {
            return response()->json([
                'admission_no' => $this->generateNextAdmissionNumber()
            ]);
        }

        if ($type === 'roll') {
            $classId = $request->input('class_id', $request->input('school_class_id'));
            $sectionId = $request->input('section_id');

            if (!$classId && $sectionId) {
                $sec = Section::find($sectionId);
                if ($sec) {
                    $classId = $sec->class_id;
                }
            }

            if (!$classId) {
                return response()->json(['error' => 'Class is required'], 400);
            }

            $query = StudentEnrollment::where('class_id', $classId);
            if ($sectionId) {
                $query->where('section_id', $sectionId);
            }
            $studentIds = $query->pluck('student_id');

            $maxRoll = Student::whereIn('id', $studentIds)
                ->whereNotNull('roll_no')
                ->pluck('roll_no')
                ->map(function ($val) {
                    return preg_match('/(\d+)/', $val, $m) ? (int)$m[1] : 0;
                })->max();

            $nextRoll = ($maxRoll ?? 0) + 1;
            return response()->json([
                'roll_no' => (string)$nextRoll
            ]);
        }

        return response()->json(['error' => 'Invalid generation type'], 400);
    }

    public function fieldCheck(Request $request)
    {
        $field = $request->input('field');
        $value = trim($request->input('value', ''));
        $ignoreStudentId = $request->input('ignore_student_id');

        if (empty($value) && $field !== 'duplicate_student') {
            return response()->json(['field' => $field, 'status' => 'ok']);
        }

        if ($field === 'admission_no') {
            $exists = Student::withTrashed()
                ->when($ignoreStudentId, fn($q) => $q->where('id', '!=', $ignoreStudentId))
                ->where('admission_no', $value)
                ->exists();

            if ($exists) {
                $suggested = $this->generateNextAdmissionNumber();
                return response()->json([
                    'field' => 'admission_no',
                    'status' => 'taken',
                    'message' => 'This admission number is already in use on the platform.',
                    'suggestion' => [
                        'label' => "Use {$suggested}",
                        'value' => $suggested,
                    ],
                    'action' => null,
                ]);
            }
            return response()->json(['field' => 'admission_no', 'status' => 'ok']);
        }

        if ($field === 'roll_no') {
            $classId = $request->input('class_id');
            $sectionId = $request->input('section_id');
            if ($classId && $sectionId) {
                $session = AcademicSession::where('is_current', true)->first();
                $sessionId = $session ? $session->id : 1;

                $enrollmentQuery = StudentEnrollment::where('class_id', $classId)
                    ->where('section_id', $sectionId)
                    ->where('session_id', $sessionId);
                $studentIds = $enrollmentQuery->pluck('student_id');

                $exists = Student::whereIn('id', $studentIds)
                    ->when($ignoreStudentId, fn($q) => $q->where('id', '!=', $ignoreStudentId))
                    ->where('roll_no', $value)
                    ->exists();

                if ($exists) {
                    return response()->json([
                        'field' => 'roll_no',
                        'status' => 'taken',
                        'message' => 'Roll number already assigned to another student in this class/section.',
                    ]);
                }
            }
            return response()->json(['field' => 'roll_no', 'status' => 'ok']);
        }

        if ($field === 'student_email') {
            $existsInStudents = Student::when($ignoreStudentId, fn($q) => $q->where('id', '!=', $ignoreStudentId))
                ->where('student_email', $value)
                ->exists();
            $existsInUsers = \App\Models\User::where('email', $value)->exists();

            if ($existsInStudents || $existsInUsers) {
                return response()->json([
                    'field' => 'student_email',
                    'status' => 'taken',
                    'message' => 'This email address is already registered on the platform.',
                ]);
            }
            return response()->json(['field' => 'student_email', 'status' => 'ok']);
        }

        if ($field === 'parent_email') {
            $exists = \App\Models\User::where('email', $value)->exists();
            if ($exists) {
                return response()->json([
                    'field' => 'parent_email',
                    'status' => 'warn',
                    'message' => 'This email is already associated with an existing parent/user account.',
                ]);
            }
            return response()->json(['field' => 'parent_email', 'status' => 'ok']);
        }

        if ($field === 'parent_phone') {
            $guardian = Guardian::where('father_phone', $value)
                ->orWhere('mother_phone', $value)
                ->orWhere('emergency_contact', $value)
                ->first();

            if ($guardian) {
                $parentName = $guardian->father_name ?: $guardian->mother_name ?: 'Existing Parent';
                return response()->json([
                    'field' => 'parent_phone',
                    'status' => 'info',
                    'message' => "Found existing parent account for {$parentName} ({$value}). You can link this student as a sibling.",
                    'action' => [
                        'type' => 'link_sibling',
                        'label' => "Link to {$parentName}",
                        'parent_id' => $guardian->id,
                        'text' => "{$parentName} — {$value}",
                    ]
                ]);
            }
            return response()->json(['field' => 'parent_phone', 'status' => 'ok']);
        }

        if ($field === 'duplicate_student') {
            $first = trim($request->input('first_name', ''));
            $last = trim($request->input('last_name', ''));
            $dob = trim($request->input('date_of_birth', ''));

            if ($first && $dob) {
                $exists = Student::when($ignoreStudentId, fn($q) => $q->where('id', '!=', $ignoreStudentId))
                    ->where('first_name', 'like', $first)
                    ->where('dob', $dob)
                    ->when($last, fn($q) => $q->where('last_name', 'like', $last))
                    ->exists();

                if ($exists) {
                    return response()->json([
                        'field' => 'duplicate_student',
                        'status' => 'warn',
                        'message' => "A student with matching name ({$first}) and Date of Birth ({$dob}) is already enrolled.",
                    ]);
                }
            }
            return response()->json(['field' => 'duplicate_student', 'status' => 'ok']);
        }

        return response()->json(['field' => $field, 'status' => 'ok']);
    }

    public function searchParents(Request $request)
    {
        $q = trim($request->input('q', ''));
        $guardians = Guardian::query()
            ->when($q, function($query) use ($q) {
                $query->where('father_name', 'like', "%{$q}%")
                    ->orWhere('mother_name', 'like', "%{$q}%")
                    ->orWhere('father_phone', 'like', "%{$q}%")
                    ->orWhere('mother_phone', 'like', "%{$q}%")
                    ->orWhere('parent_email', 'like', "%{$q}%");
            })
            ->take(20)
            ->get();

        $results = $guardians->map(function($g) {
            $name = $g->father_name ?: $g->mother_name ?: 'Parent #' . $g->id;
            $phone = $g->father_phone ?: $g->mother_phone ?: '';
            $email = $g->parent_email ?: '';
            $display = $name;
            if ($phone) $display .= " — {$phone}";
            if ($email) $display .= " ({$email})";

            return [
                'id' => $g->id,
                'text' => $display,
                'father_name' => $g->father_name ?? '',
                'father_phone' => $g->father_phone ?? '',
                'father_occupation' => $g->father_occupation ?? '',
                'mother_name' => $g->mother_name ?? '',
                'mother_phone' => $g->mother_phone ?? '',
                'mother_occupation' => $g->mother_occupation ?? '',
                'parent_email' => $g->parent_email ?? '',
                'guardian_address' => $g->guardian_address ?? $g->address ?? '',
            ];
        });

        return response()->json(['results' => $results]);
    }

    private function currentSchoolId(): int
    {
        $schoolId = Auth::user()->school_id ?? null;
        if ($schoolId && School::whereKey($schoolId)->exists()) {
            return (int) $schoolId;
        }

        return (int) (School::query()->orderBy('id')->value('id') ?? 1);
    }

    public function downloadDocument($id)
    {
        $doc = StudentDocument::with('student')->findOrFail($id);
        $schoolId = $this->currentSchoolId();

        if ($doc->student && $doc->student->school_id && (int) $doc->student->school_id !== $schoolId) {
            abort(403, 'This document belongs to another school.');
        }

        if ($doc->file_path && Storage::disk('local')->exists($doc->file_path)) {
            return Storage::disk('local')->download($doc->file_path, $doc->name ?: basename($doc->file_path));
        }

        if ($doc->file_path && Storage::disk('public')->exists($doc->file_path)) {
            return Storage::disk('public')->download($doc->file_path, $doc->name ?: basename($doc->file_path));
        }

        if ($doc->file_path && file_exists(public_path($doc->file_path))) {
            return response()->download(public_path($doc->file_path), $doc->name ?: basename($doc->file_path));
        }

        abort(404, 'Document file not found on server.');
    }

    public function deleteDocument($id)
    {
        $doc = StudentDocument::with('student')->findOrFail($id);
        $schoolId = $this->currentSchoolId();

        if ($doc->student && $doc->student->school_id && (int) $doc->student->school_id !== $schoolId) {
            abort(403, 'This document belongs to another school.');
        }

        if ($doc->file_path && Storage::disk('local')->exists($doc->file_path)) {
            Storage::disk('local')->delete($doc->file_path);
        } elseif ($doc->file_path && Storage::disk('public')->exists($doc->file_path)) {
            Storage::disk('public')->delete($doc->file_path);
        } elseif ($doc->file_path && file_exists(public_path($doc->file_path))) {
            @unlink(public_path($doc->file_path));
        }
        $doc->delete();
        return response()->json(['success' => true]);
    }

    public function store(
        Request $request,
        FeeStructureService $structure,
        ?AdmissionNumberGenerator $admissionNumberGenerator = null,
        ?StudentImageService $imageService = null
    ) {
        $admissionNumberGenerator = $admissionNumberGenerator ?: app(AdmissionNumberGenerator::class);
        $imageService = $imageService ?: app(StudentImageService::class);

        $classId = $request->input('school_class_id', $request->input('class_id'));
        $dob = $request->input('date_of_birth', $request->input('dob'));
        $houseId = $request->input('student_house_id', $request->input('house_id'));
        $categoryId = $request->input('student_category_id', $request->input('category_id'));
        $parentType = $request->input('parent_type', 'new');
        $session = AcademicSession::where('is_current', true)->first();
        $sessionId = $session ? $session->id : 1;

        $rules = [
            'admission_no' => 'required|string|max:50|unique:students,admission_no',
            'roll_no' => 'required|string|max:50',
            'school_class_id' => 'required|exists:classes,id',
            'section_id' => 'required|exists:sections,id',
            'first_name' => 'required|string|max:100',
            'gender' => 'required|string|in:Male,Female,Other,male,female,other',
            'date_of_birth' => 'required|date',
            'photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:5120',
            'father_photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:5120',
            'mother_photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:5120',
            'photo_base64' => 'nullable|string',
            'father_photo_base64' => 'nullable|string',
            'mother_photo_base64' => 'nullable|string',
            'documents.*.file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
        ];

        if ($parentType === 'existing') {
            $rules['existing_parent_id'] = 'required|exists:guardians,id';
        } else {
            $rules['father_name'] = 'required|string|max:100';
            $rules['father_phone'] = 'required|string|max:30';
        }

        $validated = $request->validate($rules);

        // Enforce Roll Number uniqueness within class and section for current academic session
        $existingRoll = StudentEnrollment::where('class_id', $classId)
            ->where('section_id', $request->section_id)
            ->where('session_id', $sessionId)
            ->whereHas('student', function ($q) use ($request) {
                $q->where('roll_no', $request->roll_no);
            })
            ->exists();

        if ($existingRoll) {
            throw ValidationException::withMessages([
                'roll_no' => "Roll number '{$request->roll_no}' is already assigned to another student in this class and section."
            ]);
        }

        return DB::transaction(function () use ($request, $classId, $dob, $houseId, $categoryId, $parentType, $structure, $session, $sessionId, $admissionNumberGenerator, $imageService) {
            $school = School::first();

            // Synchronize sequence with the chosen admission number
            $admissionNumberGenerator->syncSequence($request->admission_no);

            // Handle Photo Uploads (Files or Webcam/Base64)
            $imagePaths = $imageService->handleAdmissionImages($request);
            $photoPath = $imagePaths['photo'];
            $fatherPhotoPath = $imagePaths['father_photo'];
            $motherPhotoPath = $imagePaths['mother_photo'];

            // Create Student
            $student = Student::create([
                'school_id' => $school->id ?? 1,
                'admission_no' => $request->admission_no,
                'roll_no' => $request->roll_no,
                'first_name' => $request->first_name,
                'middle_name' => $request->middle_name,
                'last_name' => $request->last_name,
                'gender' => ucfirst(strtolower($request->gender)),
                'dob' => $dob,
                'blood_group' => $request->blood_group,
                'house_id' => $houseId ?: null,
                'category_id' => $categoryId ?: null,
                'religion' => $request->religion,
                'national_id_number' => $request->national_id_number,
                'mother_tongue' => $request->mother_tongue,
                'place_of_birth' => $request->place_of_birth,
                'nationality' => $request->nationality ?? 'Indian',
                'student_phone' => $request->student_phone,
                'student_email' => $request->student_email,
                'previous_school_details' => $request->previous_school_details,
                'opening_due_balance' => $request->opening_due_balance ?? 0,
                'bank_name' => $request->bank_name,
                'bank_account_no' => $request->bank_account_no,
                'ifsc_code' => $request->ifsc_code,
                'current_address' => $request->current_address,
                'permanent_address' => $request->permanent_address,
                'height' => $request->height,
                'weight' => $request->weight,
                'allergies' => $request->medical_history ?? $request->allergies,
                'medical_alerts' => $request->medical_history,
                'admission_date' => $request->admission_date ?? now()->format('Y-m-d'),
                'photo' => $photoPath,
                'status' => 'active',
                'custom_fields' => $request->input('custom_fields'),
            ]);

            // Handle Guardian
            $guardian = null;
            if ($parentType === 'existing') {
                $existing = Guardian::findOrFail($request->existing_parent_id);
                $guardian = Guardian::create([
                    'student_id' => $student->id,
                    'parent_account_id' => $existing->parent_account_id ?: $existing->id,
                    'father_name' => $existing->father_name,
                    'father_middle_name' => $existing->father_middle_name,
                    'father_phone' => $existing->father_phone,
                    'father_occupation' => $existing->father_occupation,
                    'father_qualification' => $existing->father_qualification,
                    'father_aadhaar' => $existing->father_aadhaar,
                    'father_photo' => $existing->father_photo,
                    'mother_name' => $existing->mother_name,
                    'mother_middle_name' => $existing->mother_middle_name,
                    'mother_phone' => $existing->mother_phone,
                    'mother_occupation' => $existing->mother_occupation,
                    'mother_qualification' => $existing->mother_qualification,
                    'mother_aadhaar' => $existing->mother_aadhaar,
                    'mother_photo' => $existing->mother_photo,
                    'parent_email' => $existing->parent_email,
                    'guardian_is' => $existing->guardian_is ?? 'father',
                    'guardian_name' => $existing->guardian_name,
                    'guardian_relation' => $existing->guardian_relation,
                    'guardian_phone' => $existing->guardian_phone,
                    'guardian_occupation' => $existing->guardian_occupation,
                    'emergency_contact_name' => $existing->emergency_contact_name,
                    'emergency_contact_phone' => $existing->emergency_contact_phone,
                    'guardian_address' => $existing->guardian_address ?? $existing->address,
                    'address' => $existing->address,
                ]);
            } else {
                $guardianIs = $request->input('guardian_is', 'father');
                $guardian = Guardian::create([
                    'student_id' => $student->id,
                    'father_name' => $request->father_name ?? 'N/A',
                    'father_middle_name' => $request->father_middle_name,
                    'father_phone' => $request->father_phone,
                    'father_occupation' => $request->father_occupation,
                    'father_qualification' => $request->father_qualification,
                    'father_aadhaar' => $request->father_aadhaar,
                    'father_photo' => $fatherPhotoPath,
                    'mother_name' => $request->mother_name,
                    'mother_middle_name' => $request->mother_middle_name,
                    'mother_phone' => $request->mother_phone,
                    'mother_occupation' => $request->mother_occupation,
                    'mother_qualification' => $request->mother_qualification,
                    'mother_aadhaar' => $request->mother_aadhaar,
                    'mother_photo' => $motherPhotoPath,
                    'parent_email' => $request->parent_email,
                    'guardian_is' => $guardianIs,
                    'guardian_name' => $guardianIs === 'other' ? $request->guardian_name : ($guardianIs === 'mother' ? $request->mother_name : $request->father_name),
                    'guardian_relation' => $guardianIs === 'other' ? $request->guardian_relation : ($guardianIs === 'mother' ? 'Mother' : 'Father'),
                    'guardian_phone' => $guardianIs === 'other' ? $request->guardian_phone : ($guardianIs === 'mother' ? $request->mother_phone : $request->father_phone),
                    'guardian_occupation' => $guardianIs === 'other' ? $request->guardian_occupation : ($guardianIs === 'mother' ? $request->mother_occupation : $request->father_occupation),
                    'emergency_contact_name' => $request->emergency_contact_name,
                    'emergency_contact_phone' => $request->emergency_contact_phone ?? $request->father_phone,
                    'guardian_address' => $request->guardian_address ?? $request->address,
                    'address' => $request->guardian_address ?? $request->address ?? $request->permanent_address,
                ]);
            }

            // User Accounts Provisioning for Student and Parent
            if ($request->filled('student_email')) {
                $studentEmail = trim($request->input('student_email'));
                $studentUser = User::where('email', $studentEmail)->first();
                if (!$studentUser) {
                    $studentPassword = $request->input('student_password') ?: $request->input('admission_no', 'Student@' . date('Y'));
                    $studentUser = User::create([
                        'name' => trim($student->first_name . ' ' . ($student->last_name ?? '')),
                        'email' => $studentEmail,
                        'password' => Hash::make($studentPassword),
                        'role' => 'STUDENT',
                        'school_id' => $school->id ?? 1,
                        'must_change_password' => true,
                    ]);
                }
                if ($studentUser && !$student->user_id) {
                    $student->update(['user_id' => $studentUser->id]);
                }
            }

            if ($request->filled('parent_email')) {
                $parentEmail = trim($request->input('parent_email'));
                $parentUser = User::where('email', $parentEmail)->first();
                if (!$parentUser) {
                    $parentPassword = $request->input('parent_password') ?: ($request->input('father_phone') ?: 'Parent@' . date('Y'));
                    $parentUser = User::create([
                        'name' => $guardian->guardian_name ?: ($request->father_name ?? 'Parent'),
                        'email' => $parentEmail,
                        'password' => Hash::make($parentPassword),
                        'role' => 'PARENT',
                        'school_id' => $school->id ?? 1,
                        'must_change_password' => true,
                    ]);
                }
                if ($guardian && !$guardian->parent_account_id) {
                    $guardian->update(['parent_account_id' => $parentUser->id]);
                }
            }

            // Create Student Enrollment
            StudentEnrollment::create([
                'student_id' => $student->id,
                'session_id' => $sessionId,
                'class_id' => $classId,
                'section_id' => $request->section_id,
                'enrolled_at' => now()->format('Y-m-d'),
            ]);

            // Assign Opening Due Balance Allocation if any
            $openingDue = round((float)($request->opening_due_balance ?? 0), 2);
            if ($openingDue > 0) {
                $schoolId = $school->id ?? 1;
                $sessionName = $session ? $session->name : date('Y');

                $feeHead = FeeHead::firstOrCreate(
                    ['name' => 'Previous Dues / Opening Balance'],
                    ['school_id' => $schoolId, 'description' => 'Opening balance / arrears brought forward at student admission', 'is_active' => true]
                );

                $feeGroup = FeeGroup::firstOrCreate(
                    ['name' => "Admission Opening Balances ({$sessionName})", 'session_id' => $sessionId],
                    ['school_id' => $schoolId, 'description' => 'Opening balance fees allocated at student admission.']
                );

                $feeType = FeeType::firstOrCreate(
                    ['fee_group_id' => $feeGroup->id, 'name' => 'Opening Balance Dues'],
                    ['fee_head_id' => $feeHead->id]
                );

                $feeMaster = FeeMaster::firstOrCreate(
                    ['fee_type_id' => $feeType->id, 'session_id' => $sessionId, 'is_arrears' => true],
                    ['school_id' => $schoolId, 'class_id' => null, 'amount' => 0, 'due_date' => now()->toDateString(), 'fine_amount' => 0]
                );

                FeeLedger::within(
                    [
                        'type' => 'carry_forward',
                        'reference' => "Opening Dues #{$student->admission_no}",
                        'note' => "Opening balance fee allocated at student admission",
                        'user_id' => auth()->id(),
                    ],
                    function () use ($student, $feeMaster, $openingDue) {
                        return StudentFeeAllocation::create([
                            'student_id' => $student->id,
                            'fee_master_id' => $feeMaster->id,
                            'discount_amount' => 0,
                            'final_amount' => $openingDue,
                            'paid_amount' => 0,
                            'status' => StudentFeeAllocation::STATUS_UNPAID,
                        ]);
                    }
                );
            }

            // Assign Selected Fee Groups with Mid-term Proration support
            $feeGroupIds = $request->input('fee_group_ids', []);
            $skipPastDue = $request->boolean('skip_past_due_fees', true);
            if (!empty($feeGroupIds) && is_array($feeGroupIds)) {
                $student->load('latestEnrollment');
                $groups = FeeGroup::whereIn('id', $feeGroupIds)->get();
                foreach ($groups as $grp) {
                    try {
                        $structure->assign($grp, collect([$student]), $skipPastDue);
                    } catch (\Exception $e) {
                        \Log::warning("Could not auto-assign fee group {$grp->id} to student {$student->id}: " . $e->getMessage());
                    }
                }
            }

            // Handle Dynamic Documents (Stored securely in private local disk)
            if ($request->has('documents') && is_array($request->documents)) {
                foreach ($request->documents as $docRow) {
                    $docName = $docRow['name'] ?? null;
                    $docFile = $docRow['file'] ?? null;
                    if ($docFile && $docFile->isValid()) {
                        $ext = $docFile->extension() ?: 'bin';
                        $docFileName = 'doc_' . time() . '_' . Str::random(8) . '.' . $ext;
                        $fileSize = $docFile->getSize();
                        $fileType = $docFile->getMimeType() ?: $docFile->getClientMimeType();
                        $origName = $docFile->getClientOriginalName();
                        $storedPath = $docFile->storeAs('student_documents', $docFileName, 'local');
                        StudentDocument::create([
                            'student_id' => $student->id,
                            'name' => $docName ?: $origName,
                            'file_path' => $storedPath,
                            'file_size' => $fileSize,
                            'file_type' => $fileType,
                        ]);
                    }
                }
            }

            // Initialize Parental & Regulatory Privacy Consents (DPDP Act 2023 & GDPR)
            $consentPreferences = [
                \App\Models\PrivacyConsent::PURPOSE_TRANSPORT => $request->boolean('consent_transport', true) ? 'granted' : 'declined',
                \App\Models\PrivacyConsent::PURPOSE_MEDIA => $request->boolean('consent_media', false) ? 'granted' : 'declined',
                \App\Models\PrivacyConsent::PURPOSE_EDTECH => $request->boolean('consent_edtech', false) ? 'granted' : 'declined',
                \App\Models\PrivacyConsent::PURPOSE_BIOMETRIC => $request->boolean('consent_biometric', false) ? 'granted' : 'declined',
            ];
            app(\App\Services\Privacy\PrivacyConsentService::class)->initializeDefaultConsents(
                student: $student,
                preferences: $consentPreferences,
                guardianId: $guardian->id ?? null,
                verificationMethod: 'admission_form_verified',
                ipAddress: $request->ip()
            );

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 200,
                    'redirect' => route('students.show', $student->id),
                    'message' => 'Student admitted successfully into the SIS portal!',
                ]);
            }

            return redirect()->route('students.show', $student->id)->with('success', 'Student enrolled successfully!');
        });
    }

    // =========================================================================
    // 4. SEARCH STUDENT BY PHOTO / FACIAL GALLERY (/school/students-face-search)
    // =========================================================================
    public function faceSearch(Request $request)
    {
        $school = School::first();
        $classes = SchoolClass::with('sections')->get();

        $query = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian'])
            ->where('status', 'active');

        if ($request->filled('class_id')) {
            $query->whereHas('latestEnrollment', function ($q) use ($request) {
                $q->where('class_id', $request->class_id);
            });
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('first_name', 'like', "%{$s}%")
                  ->orWhere('last_name', 'like', "%{$s}%")
                  ->orWhere('admission_no', 'like', "%{$s}%");
            });
        }

        $students = $query->orderBy('first_name')->paginate(20);

        return view('students.face_search', compact('school', 'classes', 'students'));
    }

    // =========================================================================
    // 5. PARENTS & GUARDIANS (/school/parents)
    // =========================================================================
    public function parents(Request $request)
    {
        $school = School::first();
        $query = Guardian::with(['student.latestEnrollment.schoolClass', 'student.latestEnrollment.section', 'parentAccount']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('father_name', 'like', "%{$s}%")
                  ->orWhere('mother_name', 'like', "%{$s}%")
                  ->orWhere('father_phone', 'like', "%{$s}%");
            });
        }

        $parents = $query->paginate(15);
        $totalParents = Guardian::count();

        return view('students.parents', compact('school', 'parents', 'totalParents'));
    }

    // =========================================================================
    // 6. STUDENT ATTENDANCE (/school/student-attendance)
    // =========================================================================
    public function attendance(Request $request)
    {
        $school = School::first();
        $classes = SchoolClass::with('sections')->get();
        $date = $request->get('date', Carbon::today()->format('Y-m-d'));
        $selectedClassId = $request->get('class_id', $classes->first()->id ?? null);
        $selectedSectionId = $request->get('section_id', null);

        $students = [];
        if ($selectedClassId) {
            $studentsQuery = Student::with(['latestEnrollment.section', 'attendances' => function ($q) use ($date) {
                $q->whereDate('date', $date);
            }])
            ->whereHas('latestEnrollment', function ($q) use ($selectedClassId, $selectedSectionId) {
                $q->where('class_id', $selectedClassId);
                if ($selectedSectionId) {
                    $q->where('section_id', $selectedSectionId);
                }
            })
            ->where('status', 'active')
            ->orderBy('first_name');

            $students = $studentsQuery->get();
        }

        return view('students.attendance', compact('school', 'classes', 'students', 'date', 'selectedClassId', 'selectedSectionId'));
    }

    public function markAttendance(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'attendance' => 'required|array',
        ]);

        $school = School::first();
        $date = $request->date;

        foreach ($request->attendance as $studentId => $status) {
            Attendance::updateOrCreate(
                ['student_id' => $studentId, 'date' => $date],
                [
                    'school_id' => $school->id ?? 1,
                    'status' => $status,
                    'remarks' => $request->remarks[$studentId] ?? null,
                ]
            );
        }

        return redirect()->back()->with('success', 'Student attendance recorded successfully for ' . $date . '!');
    }

    // =========================================================================
    // 7. BEHAVIOR RECORDS (/school/student-behavior)
    // =========================================================================
    public function behaviorRecords(Request $request)
    {
        $school = School::first();
        $students = Student::orderBy('first_name')->get();
        $query = StudentBehavior::with('student.latestEnrollment.schoolClass');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $records = $query->orderBy('date', 'desc')->paginate(15);
        $positivePoints = StudentBehavior::where('type', 'Positive')->sum('points');
        $disciplinaryCount = StudentBehavior::where('type', 'Disciplinary')->count();

        return view('students.behavior', compact('school', 'students', 'records', 'positivePoints', 'disciplinaryCount'));
    }

    public function storeBehavior(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'title' => 'required|string|max:255',
            'type' => 'required|in:Positive,Disciplinary,Warning,Award',
            'points' => 'required|integer',
            'date' => 'required|date',
        ]);

        $school = School::first();
        StudentBehavior::create([
            'school_id' => $school->id ?? 1,
            'student_id' => $request->student_id,
            'title' => $request->title,
            'type' => $request->type,
            'points' => $request->points,
            'date' => $request->date,
            'reported_by' => $request->reported_by ?? (auth()->user()->name),
            'description' => $request->description,
        ]);

        return redirect()->route('students.behavior')->with('success', 'Behavior record logged successfully!');
    }

    // =========================================================================
    // 8. STUDENT HOUSES (/school/student-houses)
    // =========================================================================
    public function houses()
    {
        $school = School::first();
        $houses = StudentHouse::withCount('students')->get();

        return view('students.houses', compact('school', 'houses'));
    }

    public function storeHouse(Request $request)
    {
        $school = School::first();
        $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                \Illuminate\Validation\Rule::unique('student_houses', 'name')->where('school_id', $school->id ?? 1),
            ],
            'color' => 'nullable|string',
            'code' => 'nullable|string',
            'captain' => 'nullable|string',
        ], [], ['name' => 'house name']);

        StudentHouse::create([
            'school_id' => $school->id ?? 1,
            'name' => $request->name,
            'color' => $request->color ?? '#3b82f6',
            'code' => $request->code,
            'captain' => $request->captain,
            'description' => $request->description,
        ]);

        return redirect()->route('students.houses')->with('success', 'Student House added successfully!');
    }

    // =========================================================================
    // 9. STUDENT CATEGORIES (/school/student-categories)
    // =========================================================================
    public function categories()
    {
        $school = School::first();
        $categories = StudentCategory::withCount('students')->get();

        return view('students.categories', compact('school', 'categories'));
    }

    public function storeCategory(Request $request)
    {
        $school = School::first();
        $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                \Illuminate\Validation\Rule::unique('student_categories', 'name')->where('school_id', $school->id ?? 1),
            ],
            'code' => 'nullable|string',
        ], [], ['name' => 'category name']);

        StudentCategory::create([
            'school_id' => $school->id ?? 1,
            'name' => $request->name,
            'code' => $request->code,
            'description' => $request->description,
        ]);

        return redirect()->route('students.categories')->with('success', 'Student Category added successfully!');
    }

    // =========================================================================
    // 10. TC & EXIT MANAGEMENT (/school/student-exits)
    // =========================================================================
    public function exits(Request $request)
    {
        $schoolId = $this->currentSchoolId();
        $school = School::find($schoolId);
        $students = Student::where('school_id', $schoolId)
            ->where('status', 'active')
            ->with('latestEnrollment.schoolClass')
            ->orderBy('first_name')
            ->get();
        $exits = StudentExit::where('school_id', $schoolId)
            ->with('student.latestEnrollment.schoolClass')
            ->orderBy('exit_date', 'desc')
            ->orderByDesc('id')
            ->paginate(15);

        return view('students.exits', compact('school', 'students', 'exits'));
    }

    public function storeExit(Request $request)
    {
        $schoolId = $this->currentSchoolId();
        $school = School::find($schoolId);

        $validated = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $schoolId)],
            'reason' => 'required|string|max:255',
            'exit_date' => 'required|date',
            'conduct' => 'nullable|string|max:100',
            'remarks' => 'nullable|string|max:500',
            'force_issue' => 'nullable|boolean',
        ]);

        $student = Student::where('school_id', $schoolId)
            ->with(['guardian', 'category', 'documents', 'latestEnrollment.schoolClass', 'latestEnrollment.section'])
            ->findOrFail($validated['student_id']);

        if ($student->status === 'withdrawn' || StudentExit::where('student_id', $student->id)->exists()) {
            return back()->with('error', 'A Transfer Certificate has already been issued for this student.');
        }

        $unpaidCount = StudentFeeAllocation::where('student_id', $student->id)
            ->where('status', '!=', 'paid')
            ->count();

        $unreturnedBooks = 0;
        if (DB::getSchemaBuilder()->hasTable('book_issues')) {
            $unreturnedBooks = DB::table('book_issues')
                ->where('member_type', 'Student')
                ->where('member_id', $student->id)
                ->whereNull('return_date')
                ->count();
        }

        if (($unpaidCount > 0 || $unreturnedBooks > 0) && !$request->boolean('force_issue')) {
            $blockers = [];
            if ($unpaidCount > 0) {
                $blockers[] = "{$unpaidCount} unpaid fee allocation(s)";
            }
            if ($unreturnedBooks > 0) {
                $blockers[] = "{$unreturnedBooks} unreturned library book(s)";
            }

            return back()->withInput()->with('error', 'Clearance pending: ' . implode(' and ', $blockers) . '. Settle dues or tick Force Issue override.');
        }

        $clearanceSummary = ($unpaidCount === 0 && $unreturnedBooks === 0)
            ? 'Fee and library clearances verified.'
            : "Issued with administrative override (pending at exit: {$unpaidCount} fee item(s), {$unreturnedBooks} library book(s)).";

        $finalRemarks = trim((string) ($validated['remarks'] ?? ''));
        $finalRemarks = $finalRemarks !== '' ? "{$finalRemarks} ({$clearanceSummary})" : $clearanceSummary;

        $exit = DB::transaction(function () use ($schoolId, $school, $student, $validated, $finalRemarks) {
            $exit = StudentExit::create([
                'school_id' => $schoolId,
                'student_id' => $student->id,
                'tc_number' => 'TC-PENDING-' . Str::random(8),
                'reason' => $validated['reason'],
                'exit_date' => $validated['exit_date'],
                'certificate_printed' => now()->format('Y-m-d'),
                'status' => 'TC Issued',
                'remarks' => $finalRemarks,
            ]);

            $tcNo = 'TC-' . date('Y') . '-' . str_pad((string) $exit->id, 4, '0', STR_PAD_LEFT);
            $exit->update(['tc_number' => $tcNo]);
            $student->update(['status' => 'withdrawn']);

            $template = CertificateTemplate::where('school_id', $schoolId)
                ->where('target_type', 'student')
                ->where('category', 'tc')
                ->orderByDesc('is_default')
                ->first();

            $verificationCode = 'VRF-' . strtoupper(Str::random(10));
            $extra = [
                'tc_number' => $tcNo,
                'leaving_date' => $validated['exit_date'],
                'leaving_reason' => $validated['reason'],
                'conduct' => $validated['conduct'] ?: 'Good',
                'remarks' => $finalRemarks,
                'student_exit_id' => $exit->id,
            ];

            $vars = CertificateRenderer::variablesForRecord(
                $student,
                'student',
                $school,
                $extra,
                $tcNo,
                $verificationCode,
                now()->toDateString()
            );

            $headerHtml = $template
                ? CertificateRenderer::renderBody($template->header_text, $vars)
                : e($school->name ?? '');
            $bodyHtml = $template
                ? CertificateRenderer::renderBody($template->body_content, $vars)
                : CertificateRenderer::renderBody(CertificateRenderer::indianTcDefaultBody(), $vars);
            $footerHtml = $template ? CertificateRenderer::renderBody($template->footer_text, $vars) : '';

            IssuedCertificate::create([
                'school_id' => $schoolId,
                'template_id' => $template?->id,
                'certificate_no' => $tcNo,
                'verification_code' => $verificationCode,
                'recipient_type' => 'student',
                'recipient_id' => $student->id,
                'academic_session_id' => $student->latestEnrollment?->session_id,
                'certificate_type' => 'Transfer Certificate',
                'title' => $template?->name ?? 'Transfer Certificate (TC)',
                'issued_by' => Auth::id(),
                'issue_date' => now()->toDateString(),
                'issued_at' => now(),
                'extra_data' => $extra,
                'rendered_snapshot' => [
                    'recipient_name' => $student->full_name ?: trim($student->first_name . ' ' . $student->last_name),
                    'recipient_sub' => $vars['class_section'],
                    'admission_no' => $student->admission_no,
                    'header_html' => $headerHtml,
                    'body_html' => $bodyHtml,
                    'footer_html' => $footerHtml,
                    'layout' => $template?->layout ?? 'Portrait',
                    'page_size' => $template?->page_size ?? 'A4',
                    'accent_color' => $template?->accent_color ?? '#14532d',
                    'border_style' => $template?->border_style ?? 'indian_tc',
                    'signatory_left_label' => $template?->signatory_left_label ?? 'Prepared by / Clerk',
                    'signatory_right_label' => $template?->signatory_right_label ?? 'Principal Signature',
                    'school_name' => $school?->name ?? '',
                    'school_address' => $school?->address ?? '',
                    'school_phone' => $school?->phone ?? '',
                    'school_email' => $school?->email ?? '',
                    'school_logo' => $school?->logo ?? null,
                    'background_image' => $template?->background_image ?? null,
                    'signature_image' => ($template?->signature_image) ?: ($school?->principal_signature_path ?? null),
                    'seal_image' => ($template?->seal_image) ?: ($school?->school_stamp_path ?? null),
                    'academic_session' => $vars['academic_session'] ?? '',
                    'affiliation_no' => $vars['affiliation_no'] ?? '',
                    'school_code' => $vars['school_code'] ?? '',
                    'udise_code' => $vars['udise_code'] ?? '',
                    'board' => $vars['board'] ?? '',
                    'book_no' => $vars['book_no'] ?? '',
                ],
                'status' => 'issued',
                'print_count' => 1,
            ]);

            return $exit;
        });

        return redirect()->route('students.exits')->with('success', 'Student Transfer Certificate (TC) #' . $exit->tc_number . ' issued successfully!');
    }

    public function printExitTc(int $id)
    {
        $schoolId = $this->currentSchoolId();
        $exit = StudentExit::where('school_id', $schoolId)
            ->with('student.guardian', 'student.latestEnrollment.schoolClass', 'student.latestEnrollment.section')
            ->findOrFail($id);

        $issued = IssuedCertificate::where('school_id', $schoolId)
            ->where('certificate_no', $exit->tc_number)
            ->first();

        if ($issued) {
            return redirect()->route('certificates.print', $issued->id);
        }

        $school = School::find($schoolId);
        $student = $exit->student;
        $vars = CertificateRenderer::variablesForRecord($student, 'student', $school, [
            'tc_number' => $exit->tc_number,
            'leaving_date' => $exit->exit_date,
            'leaving_reason' => $exit->reason,
            'conduct' => 'Good',
            'remarks' => $exit->remarks,
        ], $exit->tc_number, $exit->tc_number, $exit->certificate_printed ?? $exit->exit_date);

        $card = [
            'certificate_no' => $exit->tc_number,
            'verification_code' => $exit->tc_number,
            'title' => 'Transfer Certificate (TC)',
            'certificate_type' => 'Transfer Certificate',
            'issue_date' => Carbon::parse($exit->certificate_printed ?? $exit->exit_date)->format('d M Y'),
            'status' => 'issued',
            'header_html' => e($school?->name ?? ''),
            'body_html' => CertificateRenderer::renderBody(CertificateRenderer::indianTcDefaultBody(), $vars),
            'footer_html' => e((string) ($exit->remarks ?? '')),
            'layout' => 'Portrait',
            'page_size' => 'A4',
            'accent_color' => '#14532d',
            'border_style' => 'indian_tc',
            'signatory_left_label' => 'Prepared by / Clerk',
            'signatory_right_label' => 'Principal Signature',
            'school_name' => $school?->name ?? '',
            'school_address' => $school?->address ?? '',
            'school_phone' => $school?->phone ?? '',
            'school_email' => $school?->email ?? '',
            'school_logo' => $school?->logo ?? null,
            'background_image' => null,
            'signature_image' => $school?->principal_signature_path ?? null,
            'seal_image' => $school?->school_stamp_path ?? null,
            'academic_session' => $vars['academic_session'] ?? '',
            'affiliation_no' => $vars['affiliation_no'] ?? '',
            'school_code' => $vars['school_code'] ?? '',
            'udise_code' => $vars['udise_code'] ?? '',
            'board' => $vars['board'] ?? '',
            'book_no' => '',
            'admission_no' => $student?->admission_no ?? '',
            'barcode' => IdCard::code39($exit->tc_number),
            'verify_url' => route('certificates.verify', ['code' => $exit->tc_number]),
        ];

        return view('modules.certificates_print', [
            'school' => $school,
            'cards' => [$card],
            'isPreview' => false,
            'pageSize' => 'A4',
            'layout' => 'Portrait',
            'backUrl' => route('students.exits'),
        ]);
    }

    // =========================================================================
    // 11. STUDENT HEALTH RECORDS (/school/student-health)
    // =========================================================================
    public function health(Request $request)
    {
        $school = School::first();
        $classes = SchoolClass::with('sections')->get();

        $query = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section'])
            ->where('status', 'active');

        if ($request->filled('class_id')) {
            $query->whereHas('latestEnrollment', function ($q) use ($request) {
                $q->where('class_id', $request->class_id);
            });
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('first_name', 'like', "%{$s}%")
                  ->orWhere('last_name', 'like', "%{$s}%")
                  ->orWhere('admission_no', 'like', "%{$s}%");
            });
        }

        $students = $query->orderBy('admission_no')->paginate(15);

        return view('students.health', compact('school', 'classes', 'students'));
    }

    public function updateHealth(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'blood_group' => 'nullable|string',
            'height' => 'nullable|numeric',
            'weight' => 'nullable|numeric',
            'allergies' => 'nullable|string',
            'medical_alerts' => 'nullable|string',
        ]);

        Student::where('id', $request->student_id)->update([
            'blood_group' => $request->blood_group,
            'height' => $request->height,
            'weight' => $request->weight,
            'allergies' => $request->allergies,
            'medical_alerts' => $request->medical_alerts,
        ]);

        return redirect()->back()->with('success', 'Health record updated successfully!');
    }

    // =========================================================================
    // 12. DELETED STUDENTS (RECYCLE BIN) (/school/students-recycle-bin)
    // =========================================================================
    public function recycleBin()
    {
        $school = School::first();
        $deletedStudents = Student::onlyTrashed()
            ->with(['latestEnrollment.schoolClass', 'latestEnrollment.section'])
            ->orderBy('deleted_at', 'desc')->paginate(15);

        return view('students.recycle_bin', compact('school', 'deletedStudents'));
    }

    public function restore($id)
    {
        $student = Student::onlyTrashed()->findOrFail($id);

        DB::transaction(function () use ($student) {
            $student->restore();
            $student->update([
                'status' => 'active',
                'deleted_reason' => null,
                'deleted_by' => null,
            ]);

            if ($student->student_email) {
                User::where('email', $student->student_email)
                    ->where('role', 'STUDENT')
                    ->update(['email_verified_at' => now()]);
            }
        });

        return redirect()->back()->with('success', 'Student #' . $student->admission_no . ' restored successfully!');
    }

    // =========================================================================
    // STUDENT PROFILE DETAILS, EDIT & UPDATE
    // =========================================================================
    public function show($id)
    {
        $school = School::first();
        $student = Student::with([
            'latestEnrollment.schoolClass',
            'latestEnrollment.section',
            'guardian.parentAccount',
            'house',
            'category',
            'behaviors',
            'documents',
            'feeAllocations.feeMaster.feeType',
            'feePayments',
            'attendances' => function ($q) {
                $q->latest()->take(30);
            },
            'examMarks.schedule.exam',
            'examMarks.schedule.subject'
        ])->findOrFail($id);

        $totalDays = $student->attendances->count();
        $presentDays = $student->attendances->where('status', 'present')->count();
        $attendancePercentage = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 100;

        $totalFees = $student->feeAllocations->sum(fn ($a) => (float) $a->final_amount);
        $paidFees = $student->feeAllocations->sum(fn ($a) => (float) $a->paid_amount);
        $dueFees = $student->feeAllocations->sum(fn ($a) => $a->balance);

        return view('students.show', compact('student', 'school', 'attendancePercentage', 'totalFees', 'paidFees', 'dueFees'));
    }

    public function edit($id)
    {
        $school = School::first();
        $student = Student::with([
            'latestEnrollment.schoolClass',
            'latestEnrollment.section',
            'guardian.parentAccount',
            'house',
            'category',
            'documents',
        ])->findOrFail($id);

        $classes = SchoolClass::with('sections')->get();
        $houses = StudentHouse::all();
        $categories = StudentCategory::all();
        $currentSession = AcademicSession::where('is_current', true)->first();

        return view('students.edit', compact('student', 'classes', 'houses', 'categories', 'school', 'currentSession'));
    }

    public function update(
        Request $request,
        $id,
        ?AdmissionNumberGenerator $admissionNumberGenerator = null,
        ?StudentImageService $imageService = null
    ) {
        $student = Student::with(['guardian', 'latestEnrollment'])->findOrFail($id);
        $admissionNumberGenerator = $admissionNumberGenerator ?: app(AdmissionNumberGenerator::class);
        $imageService = $imageService ?: app(StudentImageService::class);

        $classId = $request->input('school_class_id', $request->input('class_id'));
        $dob = $request->input('date_of_birth', $request->input('dob'));
        $houseId = $request->input('student_house_id', $request->input('house_id'));
        $categoryId = $request->input('student_category_id', $request->input('category_id'));
        $session = AcademicSession::where('is_current', true)->first();
        $sessionId = $session ? $session->id : 1;

        $rules = [
            'admission_no' => 'required|string|max:50|unique:students,admission_no,' . $id,
            'roll_no' => 'required|string|max:50',
            'school_class_id' => 'required|exists:classes,id',
            'section_id' => 'required|exists:sections,id',
            'first_name' => 'required|string|max:100',
            'gender' => 'required|string|in:Male,Female,Other,male,female,other',
            'date_of_birth' => 'required|date',
            'photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:5120',
            'father_photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:5120',
            'mother_photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:5120',
            'photo_base64' => 'nullable|string',
            'father_photo_base64' => 'nullable|string',
            'mother_photo_base64' => 'nullable|string',
            'remove_photo' => 'nullable',
            'remove_father_photo' => 'nullable',
            'remove_mother_photo' => 'nullable',
            'documents.*.file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
        ];

        if ($request->filled('father_name')) {
            $rules['father_name'] = 'string|max:100';
        }
        if ($request->filled('father_phone')) {
            $rules['father_phone'] = 'string|max:30';
        }

        $validated = $request->validate($rules);

        // Enforce roll number uniqueness within class and section for this session, excluding this student
        $existingRoll = StudentEnrollment::where('class_id', $classId)
            ->where('section_id', $request->section_id)
            ->where('session_id', $sessionId)
            ->where('student_id', '!=', $id)
            ->whereHas('student', function ($q) use ($request) {
                $q->where('roll_no', $request->roll_no);
            })
            ->exists();

        if ($existingRoll) {
            throw ValidationException::withMessages([
                'roll_no' => "Roll number '{$request->roll_no}' is already assigned to another student in this class and section."
            ]);
        }

        return DB::transaction(function () use ($request, $student, $classId, $dob, $houseId, $categoryId, $sessionId, $admissionNumberGenerator, $imageService) {
            $admissionNumberGenerator->syncSequence($request->admission_no);

            // Handle Photo Uploads, Replacements & Deletions
            $imagePaths = $imageService->handleAdmissionImages($request, $student);
            $photoPath = $imagePaths['photo'];
            $fatherPhotoPath = $imagePaths['father_photo'];
            $motherPhotoPath = $imagePaths['mother_photo'];

            $oldEmail = $student->student_email;

            // Update Student
            $student->update([
                'admission_no' => $request->admission_no,
                'roll_no' => $request->roll_no,
                'first_name' => $request->first_name,
                'middle_name' => $request->middle_name,
                'last_name' => $request->last_name,
                'gender' => ucfirst(strtolower($request->gender)),
                'dob' => $dob,
                'blood_group' => $request->blood_group,
                'house_id' => $houseId ?: null,
                'category_id' => $categoryId ?: null,
                'religion' => $request->religion,
                'national_id_number' => $request->national_id_number,
                'mother_tongue' => $request->mother_tongue,
                'place_of_birth' => $request->place_of_birth,
                'nationality' => $request->nationality ?? 'Indian',
                'student_phone' => $request->student_phone,
                'student_email' => $request->student_email,
                'previous_school_details' => $request->previous_school_details,
                'bank_name' => $request->bank_name,
                'bank_account_no' => $request->bank_account_no,
                'ifsc_code' => $request->ifsc_code,
                'current_address' => $request->current_address,
                'permanent_address' => $request->permanent_address,
                'height' => $request->height,
                'weight' => $request->weight,
                'allergies' => $request->medical_history ?? $request->allergies,
                'medical_alerts' => $request->medical_history,
                'admission_date' => $request->admission_date ?? $student->admission_date,
                'photo' => $photoPath,
                'custom_fields' => $request->input('custom_fields'),
            ]);

            // Update or Create Current Academic Session Enrollment
            StudentEnrollment::updateOrCreate(
                ['student_id' => $student->id, 'session_id' => $sessionId],
                [
                    'class_id' => $classId,
                    'section_id' => $request->section_id,
                    'enrolled_at' => $student->admission_date ?? now()->format('Y-m-d'),
                ]
            );

            // Update Guardian & Sibling Synchronization
            $oldParentEmail = $student->guardian?->parent_email;
            if ($student->guardian) {
                $guardianData = [
                    'father_name' => $request->father_name ?? $student->guardian->father_name,
                    'father_middle_name' => $request->father_middle_name ?? $student->guardian->father_middle_name,
                    'father_phone' => $request->father_phone ?? $student->guardian->father_phone,
                    'father_occupation' => $request->father_occupation ?? $student->guardian->father_occupation,
                    'father_qualification' => $request->father_qualification ?? $student->guardian->father_qualification,
                    'father_aadhaar' => $request->father_aadhaar ?? $student->guardian->father_aadhaar,
                    'father_photo' => $fatherPhotoPath,
                    'mother_name' => $request->mother_name ?? $student->guardian->mother_name,
                    'mother_middle_name' => $request->mother_middle_name ?? $student->guardian->mother_middle_name,
                    'mother_phone' => $request->mother_phone ?? $student->guardian->mother_phone,
                    'mother_occupation' => $request->mother_occupation ?? $student->guardian->mother_occupation,
                    'mother_qualification' => $request->mother_qualification ?? $student->guardian->mother_qualification,
                    'mother_aadhaar' => $request->mother_aadhaar ?? $student->guardian->mother_aadhaar,
                    'mother_photo' => $motherPhotoPath,
                    'parent_email' => $request->parent_email ?? $student->guardian->parent_email,
                    'emergency_contact_name' => $request->emergency_contact_name ?? $student->guardian->emergency_contact_name,
                    'emergency_contact_phone' => $request->emergency_contact_phone ?? $student->guardian->emergency_contact_phone,
                    'guardian_address' => $request->guardian_address ?? $student->guardian->guardian_address,
                    'address' => $request->guardian_address ?? $request->permanent_address ?? $student->guardian->address,
                ];

                $student->guardian->update($guardianData);

                // Sibling auto-synchronization: keep all siblings with same parent updated
                $student->guardian->syncSiblings($guardianData);
            }

            // Sync User Accounts if email or names updated
            if ($request->filled('student_email') && $request->student_email !== $oldEmail) {
                User::where('email', $oldEmail)->where('role', 'STUDENT')->update([
                    'email' => trim($request->student_email),
                    'name' => trim($student->first_name . ' ' . ($student->last_name ?? '')),
                ]);
            }

            if ($request->filled('parent_email') && $student->guardian?->parent_account_id) {
                $newParentEmail = strtolower(trim((string) $request->parent_email));
                $oldParentNormalized = $oldParentEmail ? strtolower(trim($oldParentEmail)) : null;
                if ($newParentEmail !== $oldParentNormalized) {
                    $parentAccount = User::find($student->guardian->parent_account_id);
                    $emailTaken = User::whereRaw('LOWER(email) = ?', [$newParentEmail])
                        ->where('id', '!=', $student->guardian->parent_account_id)
                        ->exists();
                    if ($parentAccount && $parentAccount->isParent() && !$emailTaken) {
                        $parentAccount->update(['email' => $newParentEmail]);
                    }
                }
            }

            // Handle Dynamic Verification Documents
            if ($request->has('documents') && is_array($request->documents)) {
                foreach ($request->documents as $docRow) {
                    $docName = $docRow['name'] ?? null;
                    $docFile = $docRow['file'] ?? null;
                    if ($docFile && $docFile->isValid()) {
                        $ext = $docFile->extension() ?: 'bin';
                        $docFileName = 'doc_' . time() . '_' . Str::random(8) . '.' . $ext;
                        $fileSize = $docFile->getSize();
                        $fileType = $docFile->getMimeType() ?: $docFile->getClientMimeType();
                        $origName = $docFile->getClientOriginalName();
                        $storedPath = $docFile->storeAs('student_documents', $docFileName, 'local');
                        StudentDocument::create([
                            'student_id' => $student->id,
                            'name' => $docName ?: $origName,
                            'file_path' => $storedPath,
                            'file_size' => $fileSize,
                            'file_type' => $fileType,
                        ]);
                    }
                }
            }

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 200,
                    'redirect' => route('students.show', $student->id),
                    'message' => 'Student record updated successfully!',
                ]);
            }

            return redirect()->route('students.show', $student->id)->with('success', 'Student record updated successfully!');
        });
    }

    public function destroy(Request $request, $id)
    {
        $student = Student::findOrFail($id);

        DB::transaction(function () use ($student, $request) {
            $student->update([
                'status' => 'inactive',
                'deleted_reason' => $request->reason ?? 'Admin removal',
                'deleted_by' => auth()->user()->name ?? 'System',
            ]);

            // Deactivate student user account if present
            if ($student->student_email) {
                User::where('email', $student->student_email)
                    ->where('role', 'STUDENT')
                    ->update(['email_verified_at' => null]);
            }

            $student->delete(); // Soft delete
        });

        return redirect()->route('students.index')->with('success', 'Student moved to Recycle Bin.');
    }

    /**
     * Quick upload or update student/parent photo via AJAX or modal.
     */
    public function updateQuickPhoto(Request $request, $id, ?StudentImageService $imageService = null)
    {
        $imageService = $imageService ?: app(StudentImageService::class);
        $student = Student::with('guardian')->findOrFail($id);

        $request->validate([
            'photo_type' => 'required|in:student,father,mother',
            'photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:5120',
            'photo_base64' => 'nullable|string',
            'remove' => 'nullable',
        ]);

        $type = $request->input('photo_type');
        $newPath = null;

        if ($request->boolean('remove')) {
            if ($type === 'student') {
                $imageService->deleteImage($student->photo);
                $student->update(['photo' => null]);
            } elseif ($student->guardian) {
                $col = ($type === 'father') ? 'father_photo' : 'mother_photo';
                $imageService->deleteImage($student->guardian->{$col});
                $student->guardian->update([$col => null]);
            }
            $message = ucfirst($type) . ' photo removed successfully.';
        } else {
            $source = $request->file('photo') ?: $request->input('photo_base64');
            if (!$source) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'No image file or webcam capture was provided.'], 422);
                }
                return back()->with('error', 'No image file or webcam capture was provided.');
            }

            $oldPath = ($type === 'student') ? $student->photo : ($student->guardian ? $student->guardian->{$type . '_photo'} : null);
            $newPath = $imageService->saveImage($source, $type, $oldPath);

            if (!$newPath) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Failed to save image. Please verify format and size.'], 422);
                }
                return back()->with('error', 'Failed to save image. Please verify format and size.');
            }

            if ($type === 'student') {
                $student->update(['photo' => $newPath]);
            } elseif ($student->guardian) {
                $col = ($type === 'father') ? 'father_photo' : 'mother_photo';
                $student->guardian->update([$col => $newPath]);
            }

            $message = ucfirst($type) . ' photo updated successfully.';
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'photo_url' => $newPath ? asset($newPath) : null,
                'photo_path' => $newPath,
                'photo_type' => $type,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    private function createOrUpdateStudentPortalUser(Student $student, ?string $plainPassword = null): array
    {
        $tempPassword = $plainPassword ?: ($student->admission_no ?: 'Student@' . date('Y'));
        $email = $student->student_email
            ? strtolower(trim($student->student_email))
            : (strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', (string) $student->admission_no)) . '@student.local');

        $user = $student->user_id ? User::find($student->user_id) : null;
        if (!$user) {
            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        }

        if ($user) {
            $user->update([
                'name' => $student->full_name,
                'password' => Hash::make($tempPassword),
                'must_change_password' => true,
                'is_active' => true,
            ]);
        } else {
            $user = User::create([
                'name' => $student->full_name,
                'email' => $email,
                'password' => Hash::make($tempPassword),
                'role' => 'STUDENT',
                'school_id' => $student->school_id ?? 1,
                'must_change_password' => true,
                'is_active' => true,
            ]);
        }

        if ((int) $student->user_id !== (int) $user->id) {
            $student->update(['user_id' => $user->id]);
        }

        return ['user' => $user, 'temp_password' => $tempPassword];
    }

    /**
     * Provisions or resets a student's portal login account from the admin screen.
     */
    public function provisionPortalAccount(Request $request, $id)
    {
        $student = Student::findOrFail($id);
        $validated = $request->validate([
            'password' => 'nullable|string|min:6|max:100',
        ]);

        $result = $this->createOrUpdateStudentPortalUser($student, $validated['password'] ?? null);

        return back()->with('success', "Student portal login ready. Admission No: {$student->admission_no} / Email: {$result['user']->email}. Temporary password set (must change on first sign-in).");
    }

    /**
     * Bulk provisions portal accounts for active students missing a linked user_id.
     */
    public function bulkProvisionPortalAccounts(Request $request)
    {
        $school = School::first();
        $schoolId = $school?->id ?? 1;

        $query = Student::where('school_id', $schoolId)
            ->where('status', 'active')
            ->whereNull('user_id');

        if ($request->filled('class_id')) {
            $classId = (int) $request->input('class_id');
            $query->whereHas('latestEnrollment', fn ($q) => $q->where('class_id', $classId));
        }

        $students = $query->orderBy('id')->get();
        if ($students->isEmpty()) {
            return back()->with('info', 'All matching active students already have portal logins.');
        }

        $createdRows = [];
        foreach ($students as $student) {
            $res = $this->createOrUpdateStudentPortalUser($student);
            $createdRows[] = [
                'admission_no' => $student->admission_no,
                'name' => $student->full_name,
                'login_email' => $res['user']->email,
                'temporary_password' => $res['temp_password'],
            ];
        }

        if ($request->boolean('download_csv')) {
            $csv = "Admission No,Student Name,Login Email,Temporary Password\n";
            foreach ($createdRows as $row) {
                $csv .= '"' . implode('","', array_map(fn ($v) => str_replace('"', '""', (string) $v), $row)) . "\"\n";
            }

            return response($csv, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="student_portal_credentials.csv"',
            ]);
        }

        return back()->with('success', count($createdRows) . ' student portal login account(s) provisioned.');
    }

    /**
     * Creates or updates a dedicated PARENT portal login account for a guardian
     * and automatically links all matching sibling guardian records.
     */
    private function createOrUpdateParentPortalUser(
        Guardian $guardian,
        ?string $plainPassword = null,
        ?string $customEmail = null,
        bool $mustChangePassword = true,
        ?bool $isActive = null,
        bool $resetPasswordWhenBlank = true
    ): array {
        $guardian->loadMissing('student');
        $primaryPhone = preg_replace('/\D+/', '', (string) ($guardian->father_phone ?: $guardian->mother_phone ?: $guardian->emergency_contact_phone));
        $generatedPassword = $primaryPhone && strlen($primaryPhone) >= 6
            ? $primaryPhone
            : ($guardian->student?->admission_no ? 'Parent@' . $guardian->student->admission_no : 'Parent@' . date('Y'));

        $displayName = trim((string) ($guardian->father_name ?: $guardian->mother_name ?: $guardian->emergency_contact_name ?: 'Parent / Guardian'));
        $customEmailClean = $customEmail ? strtolower(trim($customEmail)) : null;
        $rawEmail = $customEmailClean ?: ($guardian->parent_email ? strtolower(trim($guardian->parent_email)) : null);
        $fallbackEmail = $primaryPhone
            ? "parent.{$primaryPhone}@parent.local"
            : "parent.g{$guardian->id}@parent.local";
        $email = $rawEmail ?: $fallbackEmail;

        $user = $guardian->parent_account_id ? User::find($guardian->parent_account_id) : null;
        if ($customEmailClean) {
            $conflict = User::whereRaw('LOWER(email) = ?', [$customEmailClean])
                ->when($user, fn ($q) => $q->where('id', '!=', $user->id))
                ->first();
            if ($conflict) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'email' => "The email '{$customEmailClean}' is already used by another user account.",
                ]);
            }
        } elseif (!$user) {
            $existingByEmail = User::whereRaw('LOWER(email) = ?', [$email])->first();
            if ($existingByEmail) {
                if ($existingByEmail->isParent()) {
                    $user = $existingByEmail;
                } else {
                    // Never hijack a staff or student account sharing an email address.
                    $email = "parent.g{$guardian->id}." . substr(md5((string) $guardian->id), 0, 4) . '@parent.local';
                }
            }
        }

        $passwordToApply = $plainPassword ?: ((!$user || $resetPasswordWhenBlank) ? $generatedPassword : null);

        if ($user) {
            $updates = [
                'name' => $displayName,
                'must_change_password' => $mustChangePassword,
                'is_active' => $isActive ?? true,
            ];
            if ($customEmailClean) {
                $updates['email'] = $customEmailClean;
            }
            if ($passwordToApply !== null) {
                $updates['password'] = Hash::make($passwordToApply);
            }
            $user->update($updates);
        } else {
            $user = User::create([
                'name' => $displayName,
                'email' => $email,
                'password' => Hash::make($passwordToApply ?? $generatedPassword),
                'role' => 'PARENT',
                'school_id' => $guardian->student?->school_id ?? 1,
                'must_change_password' => $mustChangePassword,
                'is_active' => $isActive ?? true,
            ]);
        }

        $guardianUpdates = ['parent_account_id' => $user->id];
        if ($customEmailClean || !$guardian->parent_email) {
            $guardianUpdates['parent_email'] = $user->email;
        }
        // Sync matching phone/email siblings before/after setting parent_account_id
        $guardian->syncSiblings(['parent_account_id' => $user->id, 'parent_email' => $user->email]);
        $guardian->update($guardianUpdates);
        if ($guardian->parent_email) {
            Guardian::where('id', '!=', $guardian->id)
                ->whereRaw('LOWER(parent_email) = ?', [strtolower(trim($guardian->parent_email))])
                ->whereNull('parent_account_id')
                ->update(['parent_account_id' => $user->id]);
        }

        return [
            'user' => $user->fresh(),
            'temp_password' => $passwordToApply,
            'phone' => $guardian->father_phone ?: $guardian->mother_phone ?: $guardian->emergency_contact_phone,
        ];
    }

    public function provisionParentAccount(Request $request, int $id)
    {
        $guardian = Guardian::with('student')->findOrFail($id);
        $validated = $request->validate([
            'email' => 'nullable|email|max:255',
            'password' => 'nullable|string|min:6|max:100',
            'must_change_password' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'manage_form' => 'nullable|boolean',
        ]);

        $isManageForm = $request->boolean('manage_form');
        $mustChange = $isManageForm ? $request->boolean('must_change_password') : true;
        $isActive = $isManageForm ? $request->boolean('is_active', true) : true;
        $resetWhenBlank = !$isManageForm;

        $res = $this->createOrUpdateParentPortalUser(
            $guardian,
            $validated['password'] ?? null,
            $validated['email'] ?? null,
            $mustChange,
            $isActive,
            $resetWhenBlank
        );
        $phoneNote = $res['phone'] ? "Mobile: {$res['phone']} / " : '';
        $pwNote = $res['temp_password'] ? ' Password updated.' : ' Existing password retained.';

        return back()->with('success', "Parent credentials saved ({$phoneNote}Email: {$res['user']->email}).{$pwNote}");
    }

    public function toggleParentAccountStatus(Request $request, int $id)
    {
        $guardian = Guardian::with('parentAccount')->findOrFail($id);
        $user = $guardian->parentAccount;

        if (!$user || !$user->isParent()) {
            return back()->with('error', 'No parent login account is provisioned for this guardian yet.');
        }

        $nextActive = !($user->is_active !== false);
        $user->update(['is_active' => $nextActive]);

        return back()->with('success', 'Parent login account ' . ($nextActive ? 'activated.' : 'suspended.'));
    }

    public function bulkProvisionParentAccounts(Request $request)
    {
        $school = School::first();
        $schoolId = $school?->id ?? 1;

        $guardians = Guardian::with('student')
            ->whereNull('parent_account_id')
            ->whereHas('student', fn ($q) => $q->where('school_id', $schoolId)->where('status', 'active'))
            ->orderBy('id')
            ->get();

        if ($guardians->isEmpty()) {
            return back()->with('info', 'All active parent / guardian records already have portal logins.');
        }

        $createdRows = [];
        foreach ($guardians as $guardian) {
            $guardian->refresh();
            if ($guardian->parent_account_id) {
                continue;
            }
            $res = $this->createOrUpdateParentPortalUser($guardian);
            $createdRows[] = [
                'parent_name' => $res['user']->name,
                'phone' => $res['phone'] ?? '',
                'email' => $res['user']->email,
                'child_admission_no' => $guardian->student?->admission_no ?? '',
                'temporary_password' => $res['temp_password'],
            ];
        }

        if ($request->boolean('download_csv')) {
            $csv = "Parent Name,Phone,Login Email,Child Admission No,Temporary Password\n";
            foreach ($createdRows as $row) {
                $csv .= '"' . implode('","', array_map(fn ($v) => str_replace('"', '""', (string) $v), $row)) . "\"\n";
            }

            return response($csv, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="parent_portal_credentials.csv"',
            ]);
        }

        return back()->with('success', count($createdRows) . ' parent login account(s) provisioned.');
    }

    /**
     * Lists pending & recent leave, profile update, and homework submission requests.
     */
    public function portalRequests(Request $request)
    {
        $school = School::first();
        $schoolId = $school?->id ?? 1;

        $leaveRequests = StudentLeaveRequest::with(['student.latestEnrollment.schoolClass', 'student.latestEnrollment.section', 'reviewer'])
            ->where('school_id', $schoolId)
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $profileRequests = StudentProfileUpdateRequest::with(['student.latestEnrollment.schoolClass', 'student.latestEnrollment.section', 'reviewer'])
            ->where('school_id', $schoolId)
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $homeworkSubmissions = StudyHomeworkSubmission::with(['homework.subject', 'student'])
            ->whereHas('homework', fn ($q) => $q->where('school_id', $schoolId))
            ->orderByRaw("CASE WHEN status = 'submitted' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return view('students.portal_requests', compact('school', 'leaveRequests', 'profileRequests', 'homeworkSubmissions'));
    }

    public function reviewLeaveRequest(Request $request, int $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'review_remarks' => 'nullable|string|max:500',
        ]);

        $leave = StudentLeaveRequest::findOrFail($id);
        $leave->update([
            'status' => $validated['status'],
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now(),
            'review_remarks' => $validated['review_remarks'] ?? null,
        ]);

        if ($validated['status'] === 'approved' && $leave->from_date && $leave->to_date) {
            foreach (CarbonPeriod::create($leave->from_date, $leave->to_date) as $day) {
                Attendance::updateOrCreate(
                    [
                        'school_id' => $leave->school_id ?? 1,
                        'student_id' => $leave->student_id,
                        'type' => 'student',
                        'date' => $day->toDateString(),
                    ],
                    [
                        'status' => 'excused',
                        'remarks' => 'Approved ' . $leave->leave_type . ' Leave',
                    ]
                );
            }
        }

        return back()->with('success', "Leave request marked as {$validated['status']}.");
    }

    public function gradeHomeworkSubmission(Request $request, int $id)
    {
        $validated = $request->validate([
            'marks' => 'nullable|numeric|min:0|max:1000',
            'remarks' => 'nullable|string|max:500',
            'status' => 'required|in:checked,graded,resubmit',
        ]);

        $sub = StudyHomeworkSubmission::findOrFail($id);
        $sub->update([
            'marks' => $validated['marks'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
            'status' => $validated['status'],
        ]);

        return back()->with('success', 'Homework submission updated.');
    }

    public function reviewProfileRequest(Request $request, int $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'review_remarks' => 'nullable|string|max:500',
        ]);

        $req = StudentProfileUpdateRequest::with('student.guardian')->findOrFail($id);
        $req->update([
            'status' => $validated['status'],
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now(),
            'review_remarks' => $validated['review_remarks'] ?? null,
        ]);

        if ($validated['status'] === 'approved' && $req->student) {
            $changes = $req->requested_changes ?? [];
            $studentUpdates = [];
            if (!empty($changes['phone'])) {
                $studentUpdates['student_phone'] = $changes['phone'];
            }
            if (!empty($changes['email'])) {
                $studentUpdates['student_email'] = $changes['email'];
            }
            if (!empty($changes['address'])) {
                $studentUpdates['current_address'] = $changes['address'];
            }
            if (!empty($studentUpdates)) {
                $req->student->update($studentUpdates);
            }
        }

        return back()->with('success', "Profile update request marked as {$validated['status']}.");
    }
}
