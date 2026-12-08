<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Notice;
use App\Models\Event;
use App\Models\Section;
use App\Models\StudySyllabus;
use App\Models\StudyMaterial;
use App\Models\StudyClasswork;
use App\Models\StudyHomework;
use App\Models\StudyHomeworkSubmission;
use App\Models\AcademicSession;
use App\Models\CertificateRequest;
use App\Models\CertificateTemplate;
use App\Models\IssuedCertificate;
use App\Support\CertificateRenderer;
use App\Support\IdCard;
use App\Support\IdCardSheet;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ModulesController extends Controller
{
    // =========================================================================
    // 1. LIVE CLASSES
    // =========================================================================
    public function liveClasses(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'manage');
        $classes = SchoolClass::all();
        $subjects = Subject::all();
        $sessions = DB::table('live_class_sessions')->latest()->get();

        return view('modules.live_classes', compact('school', 'tab', 'classes', 'subjects', 'sessions'));
    }

    public function storeLiveClass(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'platform' => 'required|string',
            'class_name' => 'required|string',
        ]);

        DB::table('live_class_sessions')->insert([
            'title' => $request->input('title'),
            'platform' => $request->input('platform', 'Zoom'),
            'meeting_id' => 'MC-' . rand(100000, 999999),
            'join_url' => $request->input('join_url') ?: ('https://zoom.us/j/' . rand(100000000, 999999999)),
            'host_name' => $request->input('host_name') ?: 'Prof. Rajesh Sharma',
            'class_name' => $request->input('class_name'),
            'subject_name' => $request->input('subject_name') ?: 'General Studies',
            'start_time' => $request->input('start_time') ?: now()->addDay()->format('Y-m-d 10:00:00'),
            'end_time' => $request->input('end_time') ?: now()->addDay()->format('Y-m-d 11:00:00'),
            'status' => 'Scheduled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('modules.live-classes')->with('success', 'Live Virtual Class scheduled successfully!');
    }

    // =========================================================================
    // 2. APPS CENTER
    // =========================================================================
    public function appsCenter()
    {
        $school = School::first();
        return view('modules.apps_center', compact('school'));
    }

    // =========================================================================
    // 3. STUDY CENTER
    // =========================================================================
    public function studyCenter(Request $request, $activeTab = null)
    {
        $school = School::first();
        $tab = $activeTab ?? $request->query('tab', 'dashboard');
        $classes = SchoolClass::with('sections')->get();
        $subjects = Subject::all();
        $staffMembers = Staff::all();

        // Selected filters
        $defaultClass = $classes->where('name', 'Class 1')->first() ?? $classes->first();
        $selectedClassId = $request->query('school_class_id') ?? $request->query('class_id') ?? ($defaultClass->id ?? 1);
        $selectedSubjectId = $request->query('subject_id') ?? ($subjects->first()->id ?? 1);
        $selectedSectionId = $request->query('section_id');
        $selectedDate = $request->query('date');
        $selectedStatus = $request->query('status');

        // Common KPI counters
        $totalClassworks = StudyClasswork::count();
        $totalSyllabuses = StudySyllabus::count();
        $completedSyllabuses = StudySyllabus::where('status', 'completed')->count();
        $syllabusPercent = $totalSyllabuses > 0 ? round(($completedSyllabuses / $totalSyllabuses) * 100) : 0;
        $totalMaterials = StudyMaterial::count();
        $activeHomeworks = StudyHomework::where('status', 'Active')->count();
        $totalHomeworks = StudyHomework::count();

        // Materials breakdown
        $materialCounts = [
            'all' => $totalMaterials,
            'file' => StudyMaterial::where('type', 'file')->count(),
            'video' => StudyMaterial::where('type', 'video')->count(),
            'link' => StudyMaterial::where('type', 'link')->count(),
        ];

        // 1. Classwork logbook records
        $classworkQuery = StudyClasswork::with(['schoolClass', 'section', 'subject', 'staff'])->latest('date');
        if ($request->filled('school_class_id') || $request->filled('class_id')) {
            $classworkQuery->where('school_class_id', $request->query('school_class_id') ?? $request->query('class_id'));
        }
        if ($request->filled('section_id')) {
            $classworkQuery->where('section_id', $request->query('section_id'));
        }
        if ($request->filled('subject_id')) {
            $classworkQuery->where('subject_id', $request->query('subject_id'));
        }
        if ($request->filled('date')) {
            $classworkQuery->where('date', $request->query('date'));
        }
        $classworks = $classworkQuery->get();

        // 2. Syllabus structure for selected class & subject
        $syllabusUnits = StudySyllabus::with(['children.materials', 'materials'])
            ->where('school_class_id', $selectedClassId)
            ->where('subject_id', $selectedSubjectId)
            ->whereNull('parent_id')
            ->orderBy('order_no')
            ->get();

        $allSyllabusForSelect = StudySyllabus::where('school_class_id', $selectedClassId)
            ->where('subject_id', $selectedSubjectId)
            ->orderBy('order_no')
            ->get();

        $classSyllabusTotal = StudySyllabus::where('school_class_id', $selectedClassId)
            ->where('subject_id', $selectedSubjectId)
            ->count();
        $classSyllabusCompleted = StudySyllabus::where('school_class_id', $selectedClassId)
            ->where('subject_id', $selectedSubjectId)
            ->where('status', 'completed')
            ->count();
        $classSyllabusPercent = $classSyllabusTotal > 0 ? round(($classSyllabusCompleted / $classSyllabusTotal) * 100) : 0;

        // 3. Study Materials
        $materialQuery = StudyMaterial::with(['schoolClass', 'subject', 'syllabus', 'staff'])->latest();
        if ($request->filled('school_class_id') || $request->filled('class_id')) {
            $materialQuery->where('school_class_id', $request->query('school_class_id') ?? $request->query('class_id'));
        }
        if ($request->filled('subject_id')) {
            $materialQuery->where('subject_id', $request->query('subject_id'));
        }
        if ($request->filled('type') && in_array($request->query('type'), ['file', 'video', 'link'])) {
            $materialQuery->where('type', $request->query('type'));
        }
        $materials = $materialQuery->get();

        // 4. Homework & Assignments
        $homeworkQuery = StudyHomework::with(['schoolClass', 'section', 'subject', 'staff', 'material', 'submissions'])->latest();
        if ($request->filled('school_class_id') || $request->filled('class_id')) {
            $homeworkQuery->where('school_class_id', $request->query('school_class_id') ?? $request->query('class_id'));
        }
        if ($request->filled('status')) {
            $homeworkQuery->where('status', $request->query('status'));
        }
        $homeworks = $homeworkQuery->get();

        // 5. Dashboard recent items & live classes
        $recentHomeworks = StudyHomework::with(['schoolClass', 'subject', 'submissions'])->latest()->take(5)->get();
        $recentClassworks = StudyClasswork::with(['schoolClass', 'section', 'subject', 'staff'])->latest('date')->take(5)->get();
        $liveSessions = DB::table('live_class_sessions')->latest()->take(4)->get();

        return view('modules.study_center', compact(
            'school',
            'tab',
            'classes',
            'subjects',
            'staffMembers',
            'selectedClassId',
            'selectedSubjectId',
            'selectedSectionId',
            'selectedDate',
            'selectedStatus',
            'totalClassworks',
            'totalSyllabuses',
            'completedSyllabuses',
            'syllabusPercent',
            'totalMaterials',
            'activeHomeworks',
            'totalHomeworks',
            'materialCounts',
            'classworks',
            'syllabusUnits',
            'allSyllabusForSelect',
            'classSyllabusTotal',
            'classSyllabusCompleted',
            'classSyllabusPercent',
            'materials',
            'homeworks',
            'recentHomeworks',
            'recentClassworks',
            'liveSessions'
        ));
    }

    // =========================================================================
    // STUDY CENTER ACTIONS: CLASSWORK
    // =========================================================================
    public function createClasswork(Request $request)
    {
        $school = School::first();
        $classes = SchoolClass::with('sections')->get();
        $subjects = Subject::all();
        $staffMembers = Staff::all();

        return view('modules.study_center.classwork_create', compact('school', 'classes', 'subjects', 'staffMembers'));
    }

    public function storeClasswork(Request $request)
    {
        $request->validate([
            'school_class_id' => 'required',
            'subject_id' => 'required',
            'date' => 'required|date',
            'topic' => 'required|string|max:255',
        ]);

        $filePath = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/classwork'), $fileName);
            $filePath = 'uploads/classwork/' . $fileName;
        }

        StudyClasswork::create([
            'school_id' => 1,
            'school_class_id' => $request->school_class_id,
            'section_id' => $request->section_id,
            'subject_id' => $request->subject_id,
            'staff_id' => $request->staff_id,
            'date' => $request->date,
            'type' => $request->type ?? 'Classwork',
            'topic' => $request->topic,
            'content' => $request->content,
            'file_path' => $filePath,
        ]);

        return redirect()->route('study-center.classwork')->with('success', 'Classwork log entry recorded successfully.');
    }

    public function deleteClasswork($id)
    {
        $item = StudyClasswork::findOrFail($id);
        $item->delete();
        return redirect()->back()->with('success', 'Classwork entry deleted.');
    }

    // =========================================================================
    // STUDY CENTER ACTIONS: SYLLABUS
    // =========================================================================
    public function storeSyllabus(Request $request)
    {
        $request->validate([
            'school_class_id' => 'required',
            'subject_id' => 'required',
            'title' => 'required|string|max:255',
        ]);

        $orderNo = StudySyllabus::where('school_class_id', $request->school_class_id)
            ->where('subject_id', $request->subject_id)
            ->where('parent_id', $request->parent_id)
            ->count() + 1;

        StudySyllabus::create([
            'school_id' => 1,
            'school_class_id' => $request->school_class_id,
            'subject_id' => $request->subject_id,
            'parent_id' => $request->parent_id ?: null,
            'title' => $request->title,
            'description' => $request->description,
            'order_no' => $orderNo,
            'status' => 'pending',
        ]);

        return redirect()->route('study-center.syllabus', [
            'school_class_id' => $request->school_class_id,
            'subject_id' => $request->subject_id
        ])->with('success', 'Syllabus unit added successfully.');
    }

    public function toggleSyllabusStatus(Request $request, $id)
    {
        $unit = StudySyllabus::findOrFail($id);
        $unit->status = $unit->status === 'completed' ? 'pending' : 'completed';
        $unit->save();

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'status' => $unit->status]);
        }

        return redirect()->back()->with('success', 'Syllabus item updated.');
    }

    public function deleteSyllabus($id)
    {
        $unit = StudySyllabus::findOrFail($id);
        StudySyllabus::where('parent_id', $unit->id)->delete();
        $unit->delete();
        return redirect()->back()->with('success', 'Syllabus unit and its sub-topics deleted.');
    }

    // =========================================================================
    // STUDY CENTER ACTIONS: MATERIALS
    // =========================================================================
    public function storeMaterial(Request $request)
    {
        $request->validate([
            'school_class_id' => 'required',
            'subject_id' => 'required',
            'title' => 'required|string|max:255',
            'type' => 'required|in:file,video,link',
        ]);

        $filePath = null;
        $fileName = null;
        $fileSize = null;
        $contentLink = $request->content_link;

        if ($request->type === 'file' && $request->hasFile('content_file')) {
            $file = $request->file('content_file');
            $fileName = $file->getClientOriginalName();
            $fileSize = round($file->getSize() / 1024, 1) . ' KB';
            $savedName = time() . '_' . $fileName;
            $file->move(public_path('uploads/materials'), $savedName);
            $filePath = 'uploads/materials/' . $savedName;
        }

        StudyMaterial::create([
            'school_id' => 1,
            'school_class_id' => $request->school_class_id,
            'subject_id' => $request->subject_id,
            'syllabus_id' => $request->syllabus_id ?: null,
            'title' => $request->title,
            'type' => $request->type,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'content_link' => $contentLink,
            'staff_id' => 1,
        ]);

        return redirect()->route('study-center.materials', [
            'school_class_id' => $request->school_class_id,
            'subject_id' => $request->subject_id
        ])->with('success', 'Study material uploaded successfully.');
    }

    public function deleteMaterial($id)
    {
        $mat = StudyMaterial::findOrFail($id);
        $mat->delete();
        return redirect()->back()->with('success', 'Material removed.');
    }

    // =========================================================================
    // STUDY CENTER ACTIONS: HOMEWORK
    // =========================================================================
    public function createHomework(Request $request)
    {
        $school = School::first();
        $classes = SchoolClass::with('sections')->get();
        $subjects = Subject::all();
        $staffMembers = Staff::all();
        $materials = StudyMaterial::all();

        return view('modules.study_center.homework_create', compact('school', 'classes', 'subjects', 'staffMembers', 'materials'));
    }

    public function storeHomework(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'school_class_id' => 'required',
            'subject_id' => 'required',
            'due_date' => 'required|date',
        ]);

        $filePath = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/homework'), $fileName);
            $filePath = 'uploads/homework/' . $fileName;
        }

        StudyHomework::create([
            'school_id' => 1,
            'school_class_id' => $request->school_class_id,
            'section_id' => $request->section_id,
            'subject_id' => $request->subject_id,
            'staff_id' => $request->staff_id,
            'title' => $request->title,
            'description' => $request->description,
            'due_date' => $request->due_date,
            'study_material_id' => $request->study_material_id ?: null,
            'file_path' => $filePath,
            'status' => 'Active',
        ]);

        return redirect()->route('study-center.homework')->with('success', 'Homework assignment created and published to students.');
    }

    public function deleteHomework($id)
    {
        $hw = StudyHomework::findOrFail($id);
        StudyHomeworkSubmission::where('homework_id', $hw->id)->delete();
        $hw->delete();
        return redirect()->back()->with('success', 'Homework assignment removed.');
    }

    public function homeworkSubmissions($id)
    {
        $school = School::first();
        $homework = StudyHomework::with(['schoolClass', 'section', 'subject', 'staff', 'material', 'submissions.student'])->findOrFail($id);
        $submissions = $homework->submissions;
        
        // Get students in this class
        $students = DB::table('students')
            ->join('student_enrollments', 'students.id', '=', 'student_enrollments.student_id')
            ->where('student_enrollments.class_id', $homework->school_class_id)
            ->select('students.*')
            ->get();

        if ($students->isEmpty()) {
            $students = DB::table('students')->take(10)->get();
        }

        return view('modules.study_center.homework_submissions', compact('school', 'homework', 'submissions', 'students'));
    }

    public function evaluateHomeworkSubmission(Request $request, $id)
    {
        $request->validate([
            'marks' => 'required|numeric',
        ]);

        $submission = StudyHomeworkSubmission::findOrFail($id);
        $submission->marks = $request->marks;
        $submission->remarks = $request->remarks;
        $submission->status = 'Evaluated';
        $submission->save();

        return redirect()->back()->with('success', 'Homework evaluated and marks awarded to student.');
    }

    public function studyGuide(Request $request)
    {
        return $this->studyCenter($request, 'guide');
    }

    // =========================================================================
    // 4. CERTIFICATES
    // =========================================================================
    public function certificates(Request $request)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;

        $tab = in_array($request->query('tab'), ['templates', 'generate', 'issued', 'requests'], true)
            ? $request->query('tab')
            : 'templates';

        $targetType = in_array($request->query('target_type'), ['student', 'staff'], true)
            ? $request->query('target_type')
            : 'student';

        $templates = CertificateTemplate::where('school_id', $schoolId)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $classes = SchoolClass::where('school_id', $schoolId)->with('sections')->orderBy('name')->get();
        $departments = Staff::where('school_id', $schoolId)
            ->whereNotNull('department')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        $classId = $request->query('class_id');
        $sectionId = $request->query('section_id');
        $department = $request->query('department');
        $studentStatus = $request->query('status', 'active');
        $search = trim((string) $request->query('search', ''));

        $selectedClass = $classId ? $classes->firstWhere('id', (int) $classId) : null;
        $activeSections = $selectedClass ? $selectedClass->sections : collect();

        $students = collect();
        $staff = collect();
        $issuedCertificates = collect();
        $certificateRequests = collect();

        if ($tab === 'generate') {
            if ($targetType === 'staff') {
                $staff = $this->idCardStaffQuery($schoolId, $department, null, $search)
                    ->paginate(20)
                    ->withQueryString();
            } else {
                $students = Student::query()
                    ->where('students.school_id', $schoolId)
                    ->when($studentStatus !== 'all', fn ($q) => $q->where('students.status', $studentStatus))
                    ->with(['guardian', 'latestEnrollment.schoolClass', 'latestEnrollment.section'])
                    ->when($classId, fn ($q) => $q->whereHas('enrollments', fn ($e) => $e->where('class_id', $classId)))
                    ->when($sectionId, fn ($q) => $q->whereHas('enrollments', fn ($e) => $e->where('section_id', $sectionId)))
                    ->when($search !== '', function ($q) use ($search) {
                        $q->where(function ($inner) use ($search) {
                            $inner->where('students.first_name', 'like', "%{$search}%")
                                ->orWhere('students.last_name', 'like', "%{$search}%")
                                ->orWhere('students.admission_no', 'like', "%{$search}%")
                                ->orWhere('students.roll_no', 'like', "%{$search}%");
                        });
                    })
                    ->orderBy('students.first_name')
                    ->orderBy('students.id')
                    ->paginate(20)
                    ->withQueryString();
            }
        } elseif ($tab === 'issued') {
            $issueStatus = $request->query('issue_status', 'all');
            $certType = $request->query('certificate_type', 'all');

            $issuedCertificates = IssuedCertificate::where('school_id', $schoolId)
                ->with(['template', 'issuer'])
                ->when($issueStatus !== 'all', fn ($q) => $q->where('status', $issueStatus))
                ->when($certType !== 'all', fn ($q) => $q->where('certificate_type', $certType))
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($inner) use ($search) {
                        $inner->where('certificate_no', 'like', "%{$search}%")
                            ->orWhere('verification_code', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%")
                            ->orWhere('rendered_snapshot', 'like', "%{$search}%");
                    });
                })
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString();
        } elseif ($tab === 'requests') {
            $reqStatus = $request->query('req_status', 'all');
            $certificateRequests = CertificateRequest::where('school_id', $schoolId)
                ->with(['student.latestEnrollment.schoolClass', 'student.latestEnrollment.section', 'issuedCertificate'])
                ->when($reqStatus !== 'all', fn ($q) => $q->where('status', $reqStatus))
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString();
        }

        $stats = [
            'templates' => $templates->count(),
            'issued' => IssuedCertificate::where('school_id', $schoolId)->where('status', 'issued')->count(),
            'revoked' => IssuedCertificate::where('school_id', $schoolId)->where('status', 'revoked')->count(),
            'pending_requests' => CertificateRequest::where('school_id', $schoolId)->where('status', 'pending')->count(),
        ];

        $mergeTags = CertificateRenderer::MERGE_TAGS;
        $certificateTypes = IssuedCertificate::where('school_id', $schoolId)->distinct()->pluck('certificate_type');

        return view('modules.certificates', compact(
            'school', 'tab', 'targetType', 'templates', 'students', 'staff',
            'classes', 'activeSections', 'departments', 'classId', 'sectionId',
            'department', 'studentStatus', 'search', 'issuedCertificates',
            'certificateRequests', 'stats', 'mergeTags', 'certificateTypes'
        ));
    }

    public function storeCertificateTemplate(Request $request)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;

        $validated = $this->validateCertificateTemplate($request);

        $assets = $this->storeTemplateAssets($request);

        $template = DB::transaction(function () use ($schoolId, $validated, $assets, $request) {
            $isDefault = $request->boolean('is_default');
            if ($isDefault) {
                CertificateTemplate::where('school_id', $schoolId)
                    ->where('target_type', $validated['target_type'])
                    ->update(['is_default' => false]);
            }

            return CertificateTemplate::create(array_merge($validated, $assets, [
                'school_id' => $schoolId,
                'is_default' => $isDefault,
                'is_active' => true,
            ]));
        });

        return redirect()->route('modules.certificates', ['tab' => 'templates'])
            ->with('success', "Certificate template \"{$template->name}\" created.");
    }

    public function updateCertificateTemplate(Request $request, int $id)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;
        $template = CertificateTemplate::where('school_id', $schoolId)->findOrFail($id);

        $validated = $this->validateCertificateTemplate($request);
        $assets = $this->storeTemplateAssets($request, $template);

        DB::transaction(function () use ($schoolId, $template, $validated, $assets, $request) {
            $isDefault = $request->boolean('is_default', $template->is_default);
            if ($isDefault) {
                CertificateTemplate::where('school_id', $schoolId)
                    ->where('target_type', $validated['target_type'])
                    ->where('id', '!=', $template->id)
                    ->update(['is_default' => false]);
            }

            $template->update(array_merge($validated, $assets, [
                'is_default' => $isDefault,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $template->is_active,
            ]));
        });

        return redirect()->route('modules.certificates', ['tab' => 'templates'])
            ->with('success', "Certificate template \"{$template->name}\" updated.");
    }

    public function setDefaultCertificateTemplate(int $id)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;
        $template = CertificateTemplate::where('school_id', $schoolId)->findOrFail($id);

        DB::transaction(function () use ($schoolId, $template) {
            CertificateTemplate::where('school_id', $schoolId)
                ->where('target_type', $template->target_type)
                ->update(['is_default' => false]);
            $template->update(['is_default' => true]);
        });

        return redirect()->route('modules.certificates', ['tab' => 'templates'])
            ->with('success', "\"{$template->name}\" set as default {$template->target_type} certificate template.");
    }

    public function cloneCertificateTemplate(int $id)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;
        $template = CertificateTemplate::where('school_id', $schoolId)->findOrFail($id);

        $copy = $template->replicate(['is_default']);
        $copy->name = 'Copy of ' . $template->name;
        $copy->is_default = false;
        $copy->save();

        return redirect()->route('modules.certificates', ['tab' => 'templates'])
            ->with('success', "Template cloned as \"{$copy->name}\".");
    }

    public function deleteCertificateTemplate(int $id)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;
        $template = CertificateTemplate::where('school_id', $schoolId)->findOrFail($id);

        $remaining = CertificateTemplate::where('school_id', $schoolId)
            ->where('target_type', $template->target_type)
            ->count();
        if ($remaining <= 1) {
            return back()->with('error', "This is the only {$template->target_type} certificate template. Create another before deleting it.");
        }

        $wasDefault = $template->is_default;
        $targetType = $template->target_type;
        $template->delete();

        if ($wasDefault) {
            $next = CertificateTemplate::where('school_id', $schoolId)
                ->where('target_type', $targetType)
                ->orderBy('id')
                ->first();
            $next?->update(['is_default' => true]);
        }

        return redirect()->route('modules.certificates', ['tab' => 'templates'])
            ->with('success', 'Certificate template deleted.');
    }

    public function previewCertificateTemplate(int $id)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;
        $template = CertificateTemplate::where('school_id', $schoolId)->findOrFail($id);

        $vars = CertificateRenderer::sampleVariables($school, $template->target_type);
        $card = [
            'certificate_no' => $vars['certificate_no'],
            'verification_code' => $vars['verification_code'],
            'title' => $template->name,
            'certificate_type' => $template->certificate_type,
            'issue_date' => $vars['issue_date'],
            'status' => 'issued',
            'header_html' => CertificateRenderer::renderBody($template->header_text ?: '{school_name}', $vars),
            'body_html' => CertificateRenderer::renderBody($template->body_content, $vars),
            'footer_html' => CertificateRenderer::renderBody($template->footer_text, $vars),
            'layout' => $template->layout ?: 'Portrait',
            'page_size' => $template->page_size ?: 'A4',
            'accent_color' => $template->accent_color ?: '#1e3a8a',
            'border_style' => $template->border_style ?: 'classic',
            'signatory_left_label' => $template->signatory_left_label ?: 'Office Clerk',
            'signatory_right_label' => $template->signatory_right_label ?: 'Principal',
            'school_name' => $school?->name ?? '',
            'school_address' => $school?->address ?? '',
            'school_phone' => $school?->phone ?? '',
            'school_email' => $school?->email ?? '',
            'school_logo' => $school?->logo ?? null,
            'background_image' => $template->background_image,
            'signature_image' => $template->signature_image ?: ($school?->principal_signature_path ?? null),
            'seal_image' => $template->seal_image ?: ($school?->school_stamp_path ?? null),
            'academic_session' => $vars['academic_session'] ?? '',
            'affiliation_no' => $vars['affiliation_no'] ?? '',
            'school_code' => $vars['school_code'] ?? '',
            'udise_code' => $vars['udise_code'] ?? '',
            'board' => $vars['board'] ?? '',
            'book_no' => $vars['book_no'] ?? '',
            'admission_no' => $vars['admission_no'] ?? '',
            'barcode' => IdCard::code39($vars['certificate_no']),
            'verify_url' => route('certificates.verify', ['code' => $vars['verification_code']]),
        ];

        return view('modules.certificates_print', [
            'school' => $school,
            'cards' => [$card],
            'isPreview' => true,
            'pageSize' => $card['page_size'],
            'layout' => $card['layout'],
            'backUrl' => route('modules.certificates', ['tab' => 'templates']),
        ]);
    }

    public function generateCertificates(Request $request)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;

        $recipientType = $request->input('recipient_type', 'student');
        if (!in_array($recipientType, ['student', 'staff'], true)) {
            $recipientType = 'student';
        }
        $table = $recipientType === 'staff' ? 'staff' : 'students';

        $validated = $request->validate([
            'template_id' => ['required', 'integer', Rule::exists('certificate_templates', 'id')->where('school_id', $schoolId)],
            'recipient_type' => ['required', Rule::in(['student', 'staff'])],
            'recipient_ids' => ['required', 'array', 'min:1'],
            'recipient_ids.*' => ['integer', Rule::exists($table, 'id')->where('school_id', $schoolId)],
            'issue_date' => ['nullable', 'date'],
            'leaving_date' => ['nullable', 'date'],
            'leaving_reason' => ['nullable', 'string', 'max:255'],
            'conduct' => ['nullable', 'string', 'max:100'],
            'book_no' => ['nullable', 'string', 'max:50'],
            'dob_proof' => ['nullable', 'string', 'max:150'],
            'social_category' => ['nullable', 'string', 'max:80'],
            'last_exam_result' => ['nullable', 'string', 'max:200'],
            'failed_status' => ['nullable', 'string', 'max:80'],
            'subjects_studied' => ['nullable', 'string', 'max:400'],
            'promotion_status' => ['nullable', 'string', 'max:150'],
            'dues_paid_upto' => ['nullable', 'string', 'max:100'],
            'event_name' => ['nullable', 'string', 'max:255'],
            'award_position' => ['nullable', 'string', 'max:150'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ], [
            'recipient_ids.required' => 'Select at least one recipient before generating certificates.',
            'recipient_ids.*.exists' => 'One of the selected recipients does not belong to this school.',
            'template_id.exists' => 'Selected certificate template does not belong to this school.',
        ]);

        $template = CertificateTemplate::where('school_id', $schoolId)->findOrFail($validated['template_id']);
        if ($template->target_type !== $recipientType) {
            return back()->with('error', "Template \"{$template->name}\" is designed for {$template->target_type}s, not {$recipientType}s.");
        }

        $records = $recipientType === 'staff'
            ? Staff::where('school_id', $schoolId)->whereIn('id', $validated['recipient_ids'])->orderBy('first_name')->get()
            : Student::where('school_id', $schoolId)
                ->whereIn('id', $validated['recipient_ids'])
                ->with(['guardian', 'category', 'documents', 'latestEnrollment.schoolClass', 'latestEnrollment.section'])
                ->orderBy('first_name')
                ->get();

        if ($records->isEmpty()) {
            return back()->with('error', 'No matching recipients found to generate certificates.');
        }

        $extra = [
            'leaving_date' => $validated['leaving_date'] ?? null,
            'leaving_reason' => $validated['leaving_reason'] ?? null,
            'conduct' => $validated['conduct'] ?? null,
            'book_no' => $validated['book_no'] ?? null,
            'dob_proof' => $validated['dob_proof'] ?? null,
            'social_category' => $validated['social_category'] ?? null,
            'last_exam_result' => $validated['last_exam_result'] ?? null,
            'failed_status' => $validated['failed_status'] ?? null,
            'subjects_studied' => $validated['subjects_studied'] ?? null,
            'promotion_status' => $validated['promotion_status'] ?? null,
            'dues_paid_upto' => $validated['dues_paid_upto'] ?? null,
            'event_name' => $validated['event_name'] ?? null,
            'award_position' => $validated['award_position'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
        ];
        $issueDate = $validated['issue_date'] ?? now()->toDateString();

        $issuedList = DB::transaction(function () use ($records, $recipientType, $template, $school, $extra, $issueDate) {
            $out = collect();
            foreach ($records as $record) {
                $out->push($this->issueCertificateRecord($record, $recipientType, $template, $school, $extra, $issueDate));
            }
            return $out;
        });

        $cards = $issuedList->map(fn ($issued) => self::snapshotForPrint($issued, $school))->values()->all();

        return view('modules.certificates_print', [
            'school' => $school,
            'cards' => $cards,
            'isPreview' => false,
            'pageSize' => $template->page_size ?: 'A4',
            'layout' => $template->layout ?: 'Portrait',
            'backUrl' => route('modules.certificates', ['tab' => 'issued']),
        ]);
    }

    public function printIssuedCertificate(int $id)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;

        $issued = IssuedCertificate::where('school_id', $schoolId)->findOrFail($id);
        $issued->increment('print_count');

        $card = self::snapshotForPrint($issued, $school);

        return view('modules.certificates_print', [
            'school' => $school,
            'cards' => [$card],
            'isPreview' => false,
            'pageSize' => $card['page_size'] ?? 'A4',
            'layout' => $card['layout'] ?? 'Portrait',
            'backUrl' => route('modules.certificates', ['tab' => 'issued']),
        ]);
    }

    public function revokeIssuedCertificate(Request $request, int $id)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;

        $validated = $request->validate([
            'reason' => 'required|string|min:3|max:500',
        ]);

        $issued = IssuedCertificate::where('school_id', $schoolId)->findOrFail($id);
        $issued->update([
            'status' => 'revoked',
            'revoked_at' => now(),
            'revoked_by' => Auth::id(),
            'revoked_reason' => trim($validated['reason']),
        ]);

        return back()->with('success', "Certificate {$issued->certificate_no} has been revoked.");
    }

    public function exportIssuedCertificates(Request $request)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;

        $rows = IssuedCertificate::where('school_id', $schoolId)
            ->orderByDesc('id')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="issued_certificates_' . date('Y-m-d') . '.csv"',
        ];

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Certificate No', 'Verification Code', 'Certificate Type', 'Template Title',
                'Recipient Type', 'Recipient Name', 'Class / Info', 'Issue Date', 'Status', 'Print Count',
            ]);
            foreach ($rows as $row) {
                $snap = $row->rendered_snapshot ?? [];
                fputcsv($handle, [
                    $row->certificate_no,
                    $row->verification_code,
                    $row->certificate_type,
                    $row->title,
                    ucfirst($row->recipient_type),
                    $snap['recipient_name'] ?? '',
                    $snap['recipient_sub'] ?? '',
                    $row->issue_date ? $row->issue_date->format('Y-m-d') : '',
                    strtoupper($row->status),
                    $row->print_count,
                ]);
            }
            fclose($handle);
        };

        return new StreamedResponse($callback, 200, $headers);
    }

    public function handleCertificateRequest(Request $request, int $id)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;

        $certRequest = CertificateRequest::where('school_id', $schoolId)->findOrFail($id);
        if ($certRequest->status !== 'pending') {
            return back()->with('info', 'This certificate request has already been processed.');
        }

        $action = $request->input('action');
        if ($action === 'reject') {
            $validated = $request->validate([
                'admin_remarks' => 'required|string|min:3|max:500',
            ]);
            $certRequest->update([
                'status' => 'rejected',
                'admin_remarks' => trim($validated['admin_remarks']),
                'processed_by' => Auth::id(),
                'processed_at' => now(),
            ]);

            return back()->with('success', 'Certificate request rejected.');
        }

        $validated = $request->validate([
            'template_id' => ['required', 'integer', Rule::exists('certificate_templates', 'id')->where('school_id', $schoolId)],
            'admin_remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $template = CertificateTemplate::where('school_id', $schoolId)
            ->where('target_type', 'student')
            ->findOrFail($validated['template_id']);

        $student = Student::where('school_id', $schoolId)
            ->with(['guardian', 'latestEnrollment.schoolClass', 'latestEnrollment.section'])
            ->findOrFail($certRequest->student_id);

        $issued = DB::transaction(function () use ($student, $template, $school, $certRequest, $validated) {
            $issued = $this->issueCertificateRecord(
                $student,
                'student',
                $template,
                $school,
                ['remarks' => $validated['admin_remarks'] ?? $certRequest->purpose],
                now()->toDateString()
            );

            $certRequest->update([
                'status' => 'issued',
                'template_id' => $template->id,
                'admin_remarks' => $validated['admin_remarks'] ?? 'Issued by office',
                'issued_certificate_id' => $issued->id,
                'processed_by' => Auth::id(),
                'processed_at' => now(),
            ]);

            return $issued;
        });

        return back()->with('success', "Issued certificate {$issued->certificate_no} for {$student->full_name}.");
    }

    public function verifyCertificate(Request $request, ?string $code = null)
    {
        $lookup = trim((string) ($code ?? $request->query('code', '')));
        $certificate = null;

        if ($lookup !== '') {
            $certificate = IssuedCertificate::with('school')
                ->where('verification_code', $lookup)
                ->orWhere('certificate_no', $lookup)
                ->first();
        }

        return view('modules.certificate_verify', compact('lookup', 'certificate'));
    }

    private function validateCertificateTemplate(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'certificate_type' => ['required', 'string', 'max:120'],
            'target_type' => ['required', Rule::in(['student', 'staff'])],
            'category' => ['required', Rule::in(['tc', 'bonafide', 'character', 'study', 'merit', 'experience', 'relieving', 'custom'])],
            'layout' => ['required', Rule::in(CertificateRenderer::ALLOWED_LAYOUTS)],
            'page_size' => ['required', Rule::in(CertificateRenderer::ALLOWED_PAGE_SIZES)],
            'accent_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'border_style' => ['required', Rule::in(CertificateRenderer::ALLOWED_BORDERS)],
            'header_text' => ['nullable', 'string', 'max:1000'],
            'body_content' => ['required', 'string', 'max:8000'],
            'footer_text' => ['nullable', 'string', 'max:1000'],
            'signatory_left_label' => ['nullable', 'string', 'max:120'],
            'signatory_right_label' => ['nullable', 'string', 'max:120'],
            'background_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'signature_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'seal_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);
    }

    private function storeTemplateAssets(Request $request, ?CertificateTemplate $existing = null): array
    {
        $paths = [];
        foreach (['background_image', 'signature_image', 'seal_image'] as $field) {
            if ($request->boolean('remove_' . $field) && $existing && $existing->{$field}) {
                Storage::disk('public')->delete($existing->{$field});
                $paths[$field] = null;
            }
            if ($request->hasFile($field) && $request->file($field)->isValid()) {
                if ($existing && $existing->{$field}) {
                    Storage::disk('public')->delete($existing->{$field});
                }
                $file = $request->file($field);
                $ext = $file->extension() ?: 'png';
                $name = $field . '_' . time() . '_' . Str::random(6) . '.' . $ext;
                $paths[$field] = $file->storeAs('certificate_assets', $name, 'public');
            }
        }

        return $paths;
    }

    private function issueCertificateRecord(
        $record,
        string $recipientType,
        CertificateTemplate $template,
        ?School $school,
        array $extra,
        string $issueDate
    ): IssuedCertificate {
        $schoolId = $school?->id ?? $template->school_id ?? 1;
        $prefix = $template->category === 'tc' ? 'TC' : 'CERT';
        $verificationCode = 'VRF-' . strtoupper(Str::random(10));

        $issued = IssuedCertificate::create([
            'school_id' => $schoolId,
            'template_id' => $template->id,
            'certificate_no' => $prefix . '-PENDING-' . Str::random(8),
            'verification_code' => $verificationCode,
            'recipient_type' => $recipientType,
            'recipient_id' => $record->id,
            'academic_session_id' => $recipientType === 'student' ? ($record->latestEnrollment?->session_id ?? null) : null,
            'certificate_type' => $template->certificate_type,
            'title' => $template->name,
            'issued_by' => Auth::id(),
            'issue_date' => $issueDate,
            'issued_at' => now(),
            'extra_data' => array_filter($extra, fn ($v) => $v !== null && $v !== ''),
            'status' => 'issued',
            'print_count' => 1,
        ]);

        $certNo = $prefix . '-' . date('Y', strtotime($issueDate)) . '-' . str_pad((string) $issued->id, 5, '0', STR_PAD_LEFT);
        if ($template->category === 'tc' && empty($extra['tc_number'])) {
            $extra['tc_number'] = $certNo;
        }

        $vars = CertificateRenderer::variablesForRecord(
            $record,
            $recipientType,
            $school,
            $extra,
            $certNo,
            $verificationCode,
            $issueDate
        );

        $recipientName = $recipientType === 'staff'
            ? trim(($record->first_name ?? '') . ' ' . ($record->last_name ?? ''))
            : ($record->full_name ?: trim(($record->first_name ?? '') . ' ' . ($record->last_name ?? '')));

        $recipientSub = $recipientType === 'staff'
            ? trim(($record->designation ?? '') . ($record->department ? ' · ' . $record->department : ''))
            : $vars['class_section'];

        $issued->update([
            'certificate_no' => $certNo,
            'extra_data' => array_filter($extra, fn ($v) => $v !== null && $v !== ''),
            'rendered_snapshot' => [
                'recipient_name' => $recipientName,
                'recipient_sub' => $recipientSub,
                'admission_no' => $recipientType === 'student' ? ($record->admission_no ?? '') : ($record->employee_id ?? ''),
                'header_html' => CertificateRenderer::renderBody($template->header_text ?: '{school_name}', $vars),
                'body_html' => CertificateRenderer::renderBody($template->body_content, $vars),
                'footer_html' => CertificateRenderer::renderBody($template->footer_text, $vars),
                'layout' => $template->layout ?: 'Portrait',
                'page_size' => $template->page_size ?: 'A4',
                'accent_color' => $template->accent_color ?: '#1e3a8a',
                'border_style' => $template->border_style ?: 'classic',
                'signatory_left_label' => $template->signatory_left_label ?: 'Office Clerk',
                'signatory_right_label' => $template->signatory_right_label ?: 'Principal',
                'school_name' => $school?->name ?? '',
                'school_address' => $school?->address ?? '',
                'school_phone' => $school?->phone ?? '',
                'school_email' => $school?->email ?? '',
                'school_logo' => $school?->logo ?? null,
                'background_image' => $template->background_image,
                'signature_image' => $template->signature_image ?: ($school?->principal_signature_path ?? null),
                'seal_image' => $template->seal_image ?: ($school?->school_stamp_path ?? null),
                'academic_session' => $vars['academic_session'] ?? '',
                'affiliation_no' => $vars['affiliation_no'] ?? '',
                'school_code' => $vars['school_code'] ?? '',
                'udise_code' => $vars['udise_code'] ?? '',
                'board' => $vars['board'] ?? '',
                'book_no' => $vars['book_no'] ?? '',
            ],
        ]);

        return $issued->fresh();
    }

    public static function snapshotForPrint(IssuedCertificate $issued, ?School $school = null): array
    {
        $snap = $issued->rendered_snapshot ?? [];

        return [
            'id' => $issued->id,
            'certificate_no' => $issued->certificate_no,
            'verification_code' => $issued->verification_code,
            'title' => $issued->title,
            'certificate_type' => $issued->certificate_type,
            'issue_date' => $issued->issue_date ? $issued->issue_date->format('d M Y') : now()->format('d M Y'),
            'status' => $issued->status,
            'revoked_reason' => $issued->revoked_reason,
            'header_html' => $snap['header_html'] ?? e($school?->name ?? ''),
            'body_html' => $snap['body_html'] ?? '',
            'footer_html' => $snap['footer_html'] ?? '',
            'layout' => $snap['layout'] ?? 'Portrait',
            'page_size' => $snap['page_size'] ?? 'A4',
            'accent_color' => $snap['accent_color'] ?? '#1e3a8a',
            'border_style' => $snap['border_style'] ?? 'classic',
            'signatory_left_label' => $snap['signatory_left_label'] ?? 'Office Clerk',
            'signatory_right_label' => $snap['signatory_right_label'] ?? 'Principal',
            'school_name' => $snap['school_name'] ?? ($school?->name ?? ''),
            'school_address' => $snap['school_address'] ?? ($school?->address ?? ''),
            'school_phone' => $snap['school_phone'] ?? ($school?->phone ?? ''),
            'school_email' => $snap['school_email'] ?? ($school?->email ?? ''),
            'school_logo' => $snap['school_logo'] ?? ($school?->logo ?? null),
            'background_image' => $snap['background_image'] ?? null,
            'signature_image' => $snap['signature_image'] ?? ($school?->principal_signature_path ?? null),
            'seal_image' => $snap['seal_image'] ?? ($school?->school_stamp_path ?? null),
            'academic_session' => $snap['academic_session'] ?? '',
            'affiliation_no' => $snap['affiliation_no'] ?? '',
            'school_code' => $snap['school_code'] ?? ($school?->code ?? ''),
            'udise_code' => $snap['udise_code'] ?? '',
            'board' => $snap['board'] ?? '',
            'book_no' => $snap['book_no'] ?? ($issued->extra_data['book_no'] ?? ''),
            'admission_no' => $snap['admission_no'] ?? '',
            'barcode' => IdCard::code39($issued->certificate_no),
            'verify_url' => route('certificates.verify', ['code' => $issued->verification_code]),
        ];
    }

    // =========================================================================
    // 5. ID CARDS
    //
    // A printed identity card is a document the school hands a child, and the gate, the
    // library desk and the hospital read it back. So this module holds to three rules
    // that the previous version did not:
    //
    //  1. Every line comes from a record. A value that is not in the database leaves the
    //     line off the card. It is never filled with a plausible literal — the old card
    //     printed "Parent / Guardian" as the father's name, "9876543210" as the emergency
    //     contact and blood group "B+" for staff, a column that does not exist.
    //  2. Only this school's people. Every query was `School::first()` and
    //     `Student::whereIn($ids)` with no school filter, so any id in the POST printed
    //     that person's card, photo, date of birth and blood group included.
    //  3. The design decides the fields. `id_card_templates.fields_json` was stored and
    //     never read; see App\Support\IdCard.
    // =========================================================================

    /** The signed-in user's school; a fallback only so a single-school install still works. */
    private function idCardSchool(): ?School
    {
        $schoolId = Auth::user()->school_id ?? null;

        if ($schoolId) {
            $school = School::find($schoolId);
            if ($school) {
                return $school;
            }
        }

        return School::query()->orderBy('id')->first();
    }

    /**
     * One action per tab, so EnsureActionAllowed has a "Controller@action" to resolve an
     * ability from. These three screens were closure routes, which the middleware cannot
     * match against any rule in config/permissions.php.
     */
    public function idCardsStudents(Request $request)
    {
        return $this->idCards($request, 'students');
    }

    public function idCardsStaff(Request $request)
    {
        return $this->idCards($request, 'staff');
    }

    public function idCardsDesigns(Request $request)
    {
        return $this->idCards($request, 'designs');
    }

    public function idCards(Request $request, $activeTab = null)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;
        $tab = in_array($activeTab ?? $request->query('tab'), ['students', 'staff', 'designs'], true)
            ? ($activeTab ?? $request->query('tab'))
            : 'students';

        $classes = SchoolClass::where('school_id', $schoolId)->with('sections')->orderBy('name')->get();
        $departments = Staff::where('school_id', $schoolId)->whereNotNull('department')->distinct()->orderBy('department')->pluck('department');
        $designations = Staff::where('school_id', $schoolId)->whereNotNull('designation')->distinct()->orderBy('designation')->pluck('designation');

        $templates = DB::table('id_card_templates')->orderBy('card_type')->orderBy('title')->get();
        $studentTemplates = $templates->where('card_type', 'Student')->values();
        $staffTemplates = $templates->where('card_type', 'Staff')->values();

        $classId = $request->query('class_id');
        $sectionId = $request->query('section_id');
        $roleId = $request->query('role_id');
        $departmentId = $request->query('department');
        $designationId = $request->query('designation');
        $search = $request->query('search');
        $templateId = $request->query('template_id');

        $selectedClass = $classId ? $classes->firstWhere('id', (int) $classId) : null;
        $activeSections = $selectedClass ? $selectedClass->sections : collect();

        // Students. The old query left-joined student_enrollments and grouped by
        // students.id while selecting students.*, which is invalid under any strict SQL
        // mode and, for a student enrolled in more than one session, picked an arbitrary
        // row — so the card could print last year's class. The class and section now come
        // from the student's latest enrolment, and filtering is a whereHas so no join
        // duplicates a row.
        $students = $schoolId
            ? $this->idCardStudentQuery($schoolId, $classId, $sectionId, $search)->take(200)->get()
            : collect();

        $staff = $schoolId
            ? $this->idCardStaffQuery($schoolId, $departmentId, $designationId, $search)->take(200)->get()
            : collect();

        // The template a card is actually printed with. Asking for a Staff design on the
        // student tab used to be honoured, printing student records through staff field
        // lists; a mismatched id is now ignored in favour of that type's default.
        $wantedType = $tab === 'staff' ? 'Staff' : 'Student';
        $selectedTemplate = $templateId
            ? $templates->first(fn ($t) => (int) $t->id === (int) $templateId && $t->card_type === $wantedType)
            : null;
        $selectedTemplate ??= $this->defaultTemplate($wantedType, $templates);

        $templateFields = IdCard::fieldsFor($selectedTemplate, $wantedType);
        $templateUnprintable = IdCard::unprintableFields($selectedTemplate, $wantedType);

        // One card payload per listed person, built by the same code that builds the
        // printed sheet — so the row preview, the sticky live preview and the printed
        // card are the same card. The old screen had three separate renderings of it:
        // a Blade mock-up with its own fallbacks, a second one in the modal markup, and
        // a third assembled in JavaScript from data- attributes that defaulted to
        // "O+" and "9876543210".
        $cards = collect();
        if ($tab === 'staff') {
            $cards = $staff->mapWithKeys(fn ($s) => [$s->id => $this->buildCard($s, 'staff', $templateFields)]);
        } elseif ($tab === 'students') {
            $cards = $students->mapWithKeys(fn ($s) => [$s->id => $this->buildCard($s, 'student', $templateFields)]);
        }
        $previewCard = $cards->first();

        return view('modules.id_cards', compact(
            'school', 'tab', 'templates', 'studentTemplates', 'staffTemplates',
            'selectedTemplate', 'templateFields', 'templateUnprintable', 'previewCard', 'cards',
            'students', 'staff', 'classes', 'activeSections', 'departments', 'designations',
            'classId', 'sectionId', 'roleId', 'departmentId', 'designationId', 'search', 'templateId'
        ));
    }

    /** Students of this school, with everything a card needs eager-loaded. */
    private function idCardStudentQuery(int $schoolId, $classId, $sectionId, $search)
    {
        return Student::query()
            ->where('students.school_id', $schoolId)
            ->with(['guardian', 'latestEnrollment.schoolClass', 'latestEnrollment.section'])
            ->when($classId, fn ($q) => $q->whereHas('enrollments', fn ($e) => $e->where('class_id', $classId)))
            ->when($sectionId, fn ($q) => $q->whereHas('enrollments', fn ($e) => $e->where('section_id', $sectionId)))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('students.first_name', 'like', "%{$search}%")
                        ->orWhere('students.last_name', 'like', "%{$search}%")
                        ->orWhere('students.admission_no', 'like', "%{$search}%")
                        ->orWhere('students.roll_no', 'like', "%{$search}%");
                });
            })
            ->orderBy('students.first_name')
            ->orderBy('students.id');
    }

    private function idCardStaffQuery(int $schoolId, $department, $designation, $search)
    {
        return Staff::query()
            ->where('school_id', $schoolId)
            ->when($department, fn ($q) => $q->where('department', $department))
            ->when($designation, fn ($q) => $q->where('designation', $designation))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('employee_id', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('first_name')
            ->orderBy('id');
    }

    private function defaultTemplate(string $cardType, $templates = null)
    {
        $templates ??= DB::table('id_card_templates')->get();
        $ofType = $templates->where('card_type', $cardType);

        return $ofType->firstWhere('is_default', 1) ?? $ofType->first();
    }

    /**
     * Everything one card prints, resolved from the record.
     *
     * A field whose value is null yields no row: that is the whole point of building the
     * card here rather than in the Blade file, where each line ended in `?? 'literal'`.
     */
    private function buildCard($record, string $type, array $fields): array
    {
        $isStaff = ($type === 'staff');
        $name = trim(($record->first_name ?? '') . ' ' . ($record->last_name ?? ''));
        $name = $name !== '' ? $name : null;

        $idNumber = $isStaff
            ? ($record->employee_id ?: null)
            : ($record->admission_no ?: null);

        $enrollment = $isStaff ? null : $record->latestEnrollment;
        $className = $enrollment?->schoolClass?->name;
        $sectionName = $enrollment?->section?->name;
        $guardian = $isStaff ? null : $record->guardian;

        $subtitle = null;
        if (in_array('Class & Section', $fields, true) || in_array('Role/Class', $fields, true)) {
            if ($isStaff) {
                $subtitle = $this->joinParts([$record->designation ?: null, $record->department ?: null], ' • ');
            } else {
                $subtitle = $className
                    ? $this->joinParts([$className, $sectionName ? 'Section ' . $sectionName : null], ' • ')
                    : null;
            }
        }

        $rows = [];
        foreach ($fields as $field) {
            $spec = IdCard::FIELDS[$field] ?? null;
            if (!$spec || $spec['kind'] !== 'row') {
                continue;
            }

            $value = $this->fieldValue($field, $record, $isStaff, $guardian, $idNumber);
            if ($value === null || $value === '') {
                continue;
            }

            $rows[] = [
                'label' => $spec['label'] ?? $field,
                'value' => $value,
                'mono' => (bool) ($spec['mono'] ?? false),
                'accent' => (bool) ($spec['accent'] ?? false),
            ];
        }

        $wantsBarcode = (bool) array_intersect($fields, ['Barcode', 'QR Code']);

        return [
            'id' => $record->id,
            'name' => $name,
            'subtitle' => $subtitle,
            'initial' => strtoupper(substr($name ?? ($idNumber ?? '?'), 0, 1)),
            'photo' => in_array('Photo', $fields, true) ? $this->cardPhotoUrl($record) : null,
            'wantsPhoto' => in_array('Photo', $fields, true),
            'rows' => $rows,
            'barcode' => $wantsBarcode ? IdCard::code39($idNumber) : null,
            'showSignature' => in_array('Authorized Signature', $fields, true),
            'idNumber' => $idNumber,
            'className' => $className,
            'sectionName' => $sectionName,
        ];
    }

    /** The one value a field may print, or null. No field has a fallback. */
    private function fieldValue(string $field, $record, bool $isStaff, $guardian, ?string $idNumber)
    {
        switch ($field) {
            case 'Admission No':
                return $record->admission_no ?: null;

            case 'ID No':
            case 'Employee Code':
            case 'Staff ID':
                return $idNumber;

            case 'Roll No':
                return ($record->roll_no ?? '') !== '' ? (string) $record->roll_no : null;

            case 'DOB':
                return $this->formatCardDate($record->dob ?? null);

            case 'Joining Date':
                return $this->formatCardDate($record->joining_date ?? null);

            case 'Blood Group':
                // `staff` carries no blood_group column. The old card printed "B+" on
                // every staff ID because of it; now the row simply is not there.
                return $isStaff ? null : ($record->blood_group ?: null);

            case 'Father Name':
                return $guardian?->father_name ?: null;

            case 'Parent Phone':
                return $guardian ? ($guardian->father_phone ?: ($guardian->mother_phone ?: null)) : null;

            case 'Emergency Contact':
                return $guardian
                    ? ($guardian->emergency_contact_phone
                        ?: ($guardian->emergency_contact
                            ?: ($guardian->father_phone ?: ($guardian->mother_phone ?: null))))
                    : null;

            case 'Emergency Phone':
                return $isStaff ? ($record->phone ?: null) : null;

            case 'Phone':
                return $isStaff ? ($record->phone ?: null) : ($record->student_phone ?: null);

            case 'Address':
                return $isStaff ? null : ($record->current_address ?: null);

            case 'Department':
                return $isStaff ? ($record->department ?: null) : null;

            case 'Designation':
                return $isStaff ? ($record->designation ?: null) : null;

            case 'Qualification':
                return $isStaff ? ($record->qualification ?: null) : null;

            case 'Valid Upto':
                $end = AcademicSession::whereKey(AcademicSession::currentId())->value('end_date');
                return $this->formatCardDate($end);

            case 'RFID Chip UID':
                if ($isStaff) {
                    return null;
                }
                return DB::table('canteen_wallets')->where('student_id', $record->id)->value('card_uid') ?: null;
        }

        return null;
    }

    private function formatCardDate($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::parse($value)->format('d M Y');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function joinParts(array $parts, string $glue): ?string
    {
        $parts = array_filter($parts, fn ($p) => $p !== null && $p !== '');

        return $parts === [] ? null : implode($glue, $parts);
    }

    /**
     * The photo as a URL the printer can fetch, or null.
     *
     * `students.photo` holds a path relative to public/, e.g. "uploads/students/x.jpg"
     * (see App\Services\Students\StudentImageService). The print view looked for
     * `public_path('uploads/' . $photo)`, which resolves to public/uploads/uploads/...
     * and therefore never existed — so no card ever printed a photo, however many had
     * one. `staff` has no photo column at all.
     */
    private function cardPhotoUrl($record): ?string
    {
        $photo = $record->photo ?? null;
        if (!is_string($photo) || trim($photo) === '') {
            return null;
        }

        $photo = ltrim(str_replace('\\', '/', trim($photo)), '/');

        // Never let a stored value walk out of public/.
        if (str_contains($photo, '..')) {
            return null;
        }

        return file_exists(public_path($photo)) ? asset($photo) : null;
    }

    // ── Printing ──────────────────────────────────────────────────────────────

    /** Shared rules for both generate endpoints. Nothing geometric reaches CSS unvalidated. */
    private function sheetRules(): array
    {
        return [
            'template_id' => ['nullable', 'integer', 'exists:id_card_templates,id'],
            'card_size' => ['nullable', Rule::in(IdCardSheet::cardSizeChoices())],
            'custom_card_width_mm' => ['nullable', 'numeric', 'min:' . IdCardSheet::MIN_CARD_MM, 'max:' . IdCardSheet::MAX_CARD_MM],
            'custom_card_height_mm' => ['nullable', 'numeric', 'min:' . IdCardSheet::MIN_CARD_MM, 'max:' . IdCardSheet::MAX_CARD_MM],
            'paper' => ['nullable', Rule::in(IdCardSheet::paperKeys())],
            'paper_orientation' => ['nullable', Rule::in(IdCardSheet::ORIENTATIONS)],
            'margin_mm' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'gap_mm' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'output_type' => ['nullable', Rule::in(IdCardSheet::OUTPUT_TYPES)],
            'auto_images' => ['nullable', 'boolean'],
            'cut_marks' => ['nullable'],
            'align_center' => ['nullable'],
        ];
    }

    public function generateStudentIdCards(Request $request)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;

        $validated = $request->validate(array_merge($this->sheetRules(), [
            'student_ids' => ['required', 'array', 'min:1'],
            // Scoped to this school, so an id from another school's roll is rejected
            // rather than printed.
            'student_ids.*' => ['integer', Rule::exists('students', 'id')->where('school_id', $schoolId)],
        ]), [
            'student_ids.required' => 'Please tick at least one student before printing.',
            'student_ids.*.exists' => 'One of the selected students is not on this school\'s roll.',
        ]);

        $students = Student::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $validated['student_ids'])
            ->with(['guardian', 'latestEnrollment.schoolClass', 'latestEnrollment.section'])
            ->orderBy('first_name')
            ->orderBy('id')
            ->get();

        if ($students->isEmpty()) {
            return redirect()->back()->with('error', 'No student records found to generate ID cards.');
        }

        return $this->renderCardSheet($request, $validated, $students, 'student', $school);
    }

    public function generateStaffIdCards(Request $request)
    {
        $school = $this->idCardSchool();
        $schoolId = $school->id ?? 0;

        $validated = $request->validate(array_merge($this->sheetRules(), [
            'staff_ids' => ['required', 'array', 'min:1'],
            'staff_ids.*' => ['integer', Rule::exists('staff', 'id')->where('school_id', $schoolId)],
        ]), [
            'staff_ids.required' => 'Please tick at least one staff member before printing.',
            'staff_ids.*.exists' => 'One of the selected staff members is not on this school\'s register.',
        ]);

        $staff = Staff::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $validated['staff_ids'])
            ->orderBy('first_name')
            ->orderBy('id')
            ->get();

        if ($staff->isEmpty()) {
            return redirect()->back()->with('error', 'No staff records found to generate ID cards.');
        }

        return $this->renderCardSheet($request, $validated, $staff, 'staff', $school);
    }

    /** Impose the chosen people onto sheets, or hand back a ZIP of single cards. */
    private function renderCardSheet(Request $request, array $validated, $records, string $type, ?School $school)
    {
        $cardType = $type === 'staff' ? 'Staff' : 'Student';

        $template = null;
        if (!empty($validated['template_id'])) {
            $template = DB::table('id_card_templates')
                ->where('id', $validated['template_id'])
                ->where('card_type', $cardType)
                ->first();
        }
        // No hardcoded seeder ids: the old code defaulted to template 1 for students and
        // 6 for staff, which are whatever the seeder happened to insert.
        $template ??= $this->defaultTemplate($cardType);

        $cardSize = $validated['card_size'] ?? 'cr80_portrait';
        $paper = $validated['paper'] ?? 'a4';
        $orientation = $validated['paper_orientation'] ?? 'portrait';
        $marginMm = (float) ($validated['margin_mm'] ?? 10);
        $gapMm = (float) ($validated['gap_mm'] ?? 3);
        $cutMarks = $request->boolean('cut_marks');
        $alignCenter = $request->boolean('align_center');
        $outputType = $validated['output_type'] ?? 'preview';

        $dimensions = IdCardSheet::cardDimensions(
            $cardSize,
            $template,
            isset($validated['custom_card_width_mm']) ? (float) $validated['custom_card_width_mm'] : null,
            isset($validated['custom_card_height_mm']) ? (float) $validated['custom_card_height_mm'] : null
        );

        $fields = IdCard::fieldsFor($template, $cardType);
        $cards = $records->map(fn ($r) => $this->buildCard($r, $type, $fields))->values();

        if ($outputType === 'images' || $request->boolean('auto_images')) {
            return $this->downloadCardsZip($cards, $type, $template, $school, $dimensions['width'] > $dimensions['height']);
        }

        $sheetSpecs = IdCardSheet::specs(
            $paper,
            $orientation,
            $dimensions['width'],
            $dimensions['height'],
            $marginMm,
            $gapMm,
            $alignCenter
        );

        return view('modules.id_cards_print', [
            'type' => $type,
            'school' => $school,
            'records' => $records,
            'cards' => $cards,
            'template' => $template,
            'fields' => $fields,
            'cardSize' => $cardSize,
            'cardWidthMm' => $dimensions['width'],
            'cardHeightMm' => $dimensions['height'],
            'paper' => $paper,
            'paperOrientation' => $orientation,
            'cssPageSize' => IdCardSheet::cssPageSize($paper, $orientation),
            'marginMm' => $sheetSpecs['marginMm'],
            'gapMm' => $sheetSpecs['gapMm'],
            'cutMarks' => $cutMarks,
            'alignCenter' => $alignCenter,
            'outputType' => $outputType,
            'sheetSpecs' => $sheetSpecs,
            'pages' => $cards->chunk($sheetSpecs['perSheet']),
        ]);
    }

    /**
     * One PNG per card in a ZIP, for a PVC card printer.
     *
     * The previous version drew its text with GD's built-in bitmap fonts, whose largest
     * face is 9×15 pixels: on a 638×1011 image the name was about 1.5% of the card's
     * height and unreadable, and the "barcode" was the literal string "|||| | ||||| ||".
     * Text is now drawn with a TrueType face when one is available, and the card carries
     * the same Code 39 bars as the printed sheet.
     */
    private function downloadCardsZip($cards, string $type, $template, ?School $school, bool $landscape = false)
    {
        if (!class_exists(\ZipArchive::class) || !function_exists('imagecreatetruecolor')) {
            return redirect()->back()->with('error', 'This server is missing the ZIP or GD extension, so cards cannot be exported as images. Use Print Preview instead.');
        }

        $zipFile = tempnam(sys_get_temp_dir(), 'idcards_') . '.zip';
        $zip = new \ZipArchive();

        if ($zip->open($zipFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return redirect()->back()->with('error', 'Unable to create ZIP package on the server.');
        }

        $used = [];
        foreach ($cards as $card) {
            $png = $this->createCardPng($card, $type, $template, $school, $landscape);

            // Two people with no id number used to collide on one filename and the second
            // card silently replaced the first inside the archive.
            $stem = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($card['idNumber'] ?: ('ID-' . $card['id'])));
            $name = $stem;
            $n = 1;
            while (isset($used[$name])) {
                $name = $stem . '_' . (++$n);
            }
            $used[$name] = true;

            $zip->addFromString('ID_Card_' . $name . '.png', $png);
        }

        $zip->close();

        return response()
            ->download($zipFile, $type === 'staff' ? 'Staff_ID_Cards.zip' : 'Student_ID_Cards.zip')
            ->deleteFileAfterSend(true);
    }

    /** A single card as a 300 dpi PNG, drawn from the same payload as the printed sheet. */
    private function createCardPng(array $card, string $type, $template, ?School $school, bool $landscape = false): string
    {
        // 300 dpi on CR80: 54mm ≈ 638px, 85.6mm ≈ 1011px. The orientation is the one the
        // operator chose on the form, not the template's own, so the ZIP and the printed
        // sheet agree.

        $width = $landscape ? 1011 : 638;
        $height = $landscape ? 638 : 1011;

        $im = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($im, 255, 255, 255);
        $ink = imagecolorallocate($im, 15, 23, 42);
        $muted = imagecolorallocate($im, 100, 116, 139);
        $hair = imagecolorallocate($im, 203, 213, 225);
        $panel = imagecolorallocate($im, 248, 250, 252);
        imagefilledrectangle($im, 0, 0, $width, $height, $white);

        [$r, $g, $b] = $this->hexToRgb($template->bg_color ?? '#1e40af');
        $brand = imagecolorallocate($im, $r, $g, $b);

        $font = $this->cardTtfPath();
        $pad = (int) round($width * 0.07);
        $headerH = (int) round($height * 0.14);
        imagefilledrectangle($im, 0, 0, $width, $headerH, $brand);

        $this->pngText($im, strtoupper($school->name ?? ''), $width / 2, (int) ($headerH * 0.45), 20, $white, $font, 'center');
        $this->pngText(
            $im,
            $type === 'staff' ? 'STAFF IDENTITY CARD' : 'STUDENT IDENTITY CARD',
            $width / 2,
            (int) ($headerH * 0.78),
            12,
            $white,
            $font,
            'center'
        );

        $y = $headerH + (int) round($height * 0.035);

        // Photo, or the holder's initial where there is none.
        $photoW = (int) round($width * 0.36);
        $photoH = (int) round($photoW * 1.2);
        $photoX = (int) (($width - $photoW) / 2);
        imagefilledrectangle($im, $photoX, $y, $photoX + $photoW, $y + $photoH, $panel);
        imagerectangle($im, $photoX, $y, $photoX + $photoW, $y + $photoH, $hair);

        $drawn = false;
        if (!empty($card['photo'])) {
            $local = public_path(ltrim(parse_url($card['photo'], PHP_URL_PATH) ?? '', '/'));
            if (is_file($local)) {
                $src = @imagecreatefromstring((string) @file_get_contents($local));
                if ($src) {
                    imagecopyresampled($im, $src, $photoX, $y, 0, 0, $photoW, $photoH, imagesx($src), imagesy($src));
                    imagedestroy($src);
                    $drawn = true;
                }
            }
        }
        if (!$drawn) {
            // Same as the printed sheet: no photo on file is stated, so the initial is
            // not mistaken for a likeness.
            $this->pngText($im, $card['initial'] ?? '?', $width / 2, $y + (int) ($photoH * 0.55), 56, $muted, $font, 'center');
            $this->pngText($im, 'NO PHOTO', $width / 2, $y + (int) ($photoH * 0.78), 11, $hair, $font, 'center');
        }

        $y += $photoH + (int) round($height * 0.035);

        if (!empty($card['name'])) {
            $this->pngText($im, strtoupper($card['name']), $width / 2, $y, 22, $ink, $font, 'center');
            $y += (int) round($height * 0.035);
        }
        if (!empty($card['subtitle'])) {
            $this->pngText($im, $card['subtitle'], $width / 2, $y, 14, $brand, $font, 'center');
            $y += (int) round($height * 0.03);
        }

        $y += (int) round($height * 0.012);
        imageline($im, $pad, $y, $width - $pad, $y, $hair);
        $y += (int) round($height * 0.028);

        foreach ($card['rows'] as $row) {
            $this->pngText($im, $row['label'], $pad, $y, 12, $muted, $font, 'left');
            $this->pngText($im, (string) $row['value'], $width - $pad, $y, 13, $ink, $font, 'right');
            $y += (int) round($height * 0.03);
        }

        // Code 39, drawn as real bars so a scanner reads the card.
        if (!empty($card['barcode'])) {
            $barTop = $height - (int) round($height * 0.115);
            $barH = (int) round($height * 0.055);
            $avail = $width - 2 * $pad;
            $unit = max(1.0, $avail / max(1, $card['barcode']['units']));
            $x = (float) $pad;
            foreach ($card['barcode']['bars'] as $bar) {
                $w = $unit * $bar['units'];
                if ($bar['dark']) {
                    imagefilledrectangle($im, (int) round($x), $barTop, (int) round($x + $w) - 1, $barTop + $barH, $ink);
                }
                $x += $w;
            }
            $this->pngText($im, $card['barcode']['text'], $width / 2, $barTop + $barH + (int) round($height * 0.028), 12, $muted, $font, 'center');
        }

        if (!empty($card['showSignature'])) {
            $sigY = $height - (int) round($height * 0.022);
            imageline($im, $width - $pad - (int) ($width * 0.3), $sigY - 18, $width - $pad, $sigY - 18, $hair);
            $this->pngText($im, 'Authorized Signatory', $width - $pad, $sigY, 10, $muted, $font, 'right');
        }

        ob_start();
        imagepng($im);
        $data = (string) ob_get_clean();
        imagedestroy($im);

        return $data;
    }

    /** A TrueType face to draw with, or null to fall back to GD's bitmap fonts. */
    private function cardTtfPath(): ?string
    {
        if (!function_exists('imagettftext')) {
            return null;
        }

        foreach ([
            resource_path('fonts/DejaVuSans.ttf'),
            'C:/Windows/Fonts/arial.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/Library/Fonts/Arial.ttf',
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /** Draw text left-, centre- or right-aligned at a baseline, TrueType where possible. */
    private function pngText($im, string $text, $x, int $baseline, int $size, int $colour, ?string $font, string $align = 'left'): void
    {
        if ($text === '') {
            return;
        }

        if ($font !== null) {
            $box = imagettfbbox($size, 0, $font, $text);
            $textW = (int) abs($box[2] - $box[0]);
            $drawX = match ($align) {
                'center' => (int) round($x - $textW / 2),
                'right' => (int) round($x - $textW),
                default => (int) round($x),
            };
            imagettftext($im, $size, 0, $drawX, $baseline, $colour, $font, $text);

            return;
        }

        // GD's largest built-in face, so the card is at least legible without a font file.
        $gdFont = 5;
        $textW = imagefontwidth($gdFont) * strlen($text);
        $drawX = match ($align) {
            'center' => (int) round($x - $textW / 2),
            'right' => (int) round($x - $textW),
            default => (int) round($x),
        };
        imagestring($im, $gdFont, $drawX, $baseline - imagefontheight($gdFont), $text, $colour);
    }

    private function hexToRgb(?string $hex): array
    {
        $hex = ltrim((string) $hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return [30, 64, 175];
        }

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    // ── Designs ───────────────────────────────────────────────────────────────

    public function storeIdCardTemplate(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'card_type' => ['required', Rule::in(['Student', 'Staff'])],
            'layout' => ['required', Rule::in(['Vertical', 'Horizontal'])],
            'bg_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'width_mm' => ['nullable', 'numeric', 'min:' . IdCardSheet::MIN_CARD_MM, 'max:' . IdCardSheet::MAX_CARD_MM],
            'height_mm' => ['nullable', 'numeric', 'min:' . IdCardSheet::MIN_CARD_MM, 'max:' . IdCardSheet::MAX_CARD_MM],
            'fields' => ['nullable', 'array'],
            'fields.*' => [Rule::in(array_keys(IdCard::FIELDS))],
        ], [
            'bg_color.regex' => 'Pick a colour as a six-digit hex value, e.g. #1e40af.',
        ]);

        $horizontal = $validated['layout'] === 'Horizontal';
        $width = (float) ($validated['width_mm'] ?? 0) ?: ($horizontal ? 85.60 : 54.00);
        $height = (float) ($validated['height_mm'] ?? 0) ?: ($horizontal ? 54.00 : 85.60);

        // A design with no fields chosen takes that card type's standard set, so it can
        // never print a card with nothing on it.
        $fields = $validated['fields'] ?? [];
        $fields = array_values(array_filter(
            $fields,
            fn ($f) => in_array(IdCard::FIELDS[$f]['for'], [IdCard::BOTH, $validated['card_type']], true)
                && IdCard::FIELDS[$f]['kind'] !== 'none'
        ));
        if ($fields === []) {
            $fields = $validated['card_type'] === 'Staff'
                ? IdCard::DEFAULT_STAFF_FIELDS
                : IdCard::DEFAULT_STUDENT_FIELDS;
        }

        $newId = DB::table('id_card_templates')->insertGetId([
            'title' => $validated['title'],
            'card_type' => $validated['card_type'],
            'layout' => $validated['layout'],
            'width_mm' => $width,
            'height_mm' => $height,
            'bg_color' => $validated['bg_color'],
            'fields_json' => json_encode($fields),
            'is_default' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $redirectUrl = $validated['card_type'] === 'Staff'
            ? route('id-cards.staff', ['template_id' => $newId])
            : route('id-cards.students', ['template_id' => $newId]);

        return redirect($redirectUrl)->with('success', 'Card design "' . $validated['title'] . '" created.');
    }

    public function setDefaultTemplate($id)
    {
        $tpl = DB::table('id_card_templates')->where('id', $id)->first();
        if (!$tpl) {
            return redirect()->back()->with('error', 'That card design no longer exists.');
        }

        DB::transaction(function () use ($tpl, $id) {
            DB::table('id_card_templates')->where('card_type', $tpl->card_type)->update(['is_default' => 0]);
            DB::table('id_card_templates')->where('id', $id)->update(['is_default' => 1, 'updated_at' => now()]);
        });

        return redirect()->back()->with('success', 'Default card design updated.');
    }

    public function deleteIdCardTemplate($id)
    {
        $tpl = DB::table('id_card_templates')->where('id', $id)->first();
        if (!$tpl) {
            return redirect()->back()->with('error', 'That card design no longer exists.');
        }

        // Deleting the last design of a type would leave that tab with nothing to print
        // with, and the card would fall back to the built-in field list with no colour.
        $remaining = DB::table('id_card_templates')->where('card_type', $tpl->card_type)->count();
        if ($remaining <= 1) {
            return redirect()->back()->with('error', 'This is the only ' . strtolower($tpl->card_type) . ' card design. Create another before deleting it.');
        }

        DB::table('id_card_templates')->where('id', $id)->delete();

        // A deleted default leaves the type with none, so the oldest remaining design takes over.
        if ($tpl->is_default) {
            $next = DB::table('id_card_templates')->where('card_type', $tpl->card_type)->orderBy('id')->first();
            if ($next) {
                DB::table('id_card_templates')->where('id', $next->id)->update(['is_default' => 1]);
            }
        }

        return redirect()->back()->with('success', 'Card design deleted.');
    }

    // =========================================================================
    // 6. COMMUNICATE
    // =========================================================================
    public function communicate(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'notices');
        $notices = Notice::latest()->get();
        $events = Event::latest()->get();

        return view('modules.communicate', compact('school', 'tab', 'notices', 'events'));
    }

    // =========================================================================
    // 7. LIBRARY
    // =========================================================================
    public function library(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'dashboard');
        $books = DB::table('library_books')
            ->leftJoin('book_categories', 'library_books.category_id', '=', 'book_categories.id')
            ->select('library_books.*', 'book_categories.name as category_name')
            ->get();
        $categories = DB::table('book_categories')->get();
        $issues = DB::table('book_issues')
            ->join('library_books', 'book_issues.book_id', '=', 'library_books.id')
            ->select('book_issues.*', 'library_books.title as book_title')
            ->latest('book_issues.created_at')
            ->get();

        return view('modules.library', compact('school', 'tab', 'books', 'categories', 'issues'));
    }

    // =========================================================================
    // 8. INVENTORY & STOCK
    // =========================================================================
    public function inventory(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'dashboard');
        $items = DB::table('inventory_items')
            ->leftJoin('inventory_categories', 'inventory_items.category_id', '=', 'inventory_categories.id')
            ->select('inventory_items.*', 'inventory_categories.name as category_name')
            ->get();
        $categories = DB::table('inventory_categories')->get();
        $suppliers = DB::table('inventory_suppliers')->get();
        $sales = DB::table('inventory_sales')->latest()->get();

        return view('modules.inventory', compact('school', 'tab', 'items', 'categories', 'suppliers', 'sales'));
    }

    // =========================================================================
    // 9. TRANSPORT & FLEET GPS
    // =========================================================================
    public function transport(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'dashboard');
        $vehicles = DB::table('transport_vehicles')->get();
        $routes = DB::table('transport_routes')
            ->leftJoin('transport_vehicles', 'transport_routes.vehicle_id', '=', 'transport_vehicles.id')
            ->select('transport_routes.*', 'transport_vehicles.vehicle_no')
            ->get();

        return view('modules.transport', compact('school', 'tab', 'vehicles', 'routes'));
    }

    // =========================================================================
    // 10. HOSTEL MANAGEMENT
    // =========================================================================
    public function hostel(Request $request)
    {
        return redirect()->route('school.hostel.dashboard');
    }

    // =========================================================================
    // 11. HELP CENTER & KNOWLEDGE BASE
    // =========================================================================
    public function helpCenter(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'categories');
        $categories = DB::table('kb_categories')->get();
        $articles = DB::table('kb_articles')
            ->join('kb_categories', 'kb_articles.category_id', '=', 'kb_categories.id')
            ->select('kb_articles.*', 'kb_categories.name as category_name')
            ->get();

        return view('modules.help_center', compact('school', 'tab', 'categories', 'articles'));
    }

    // =========================================================================
    // 12. ASSET MANAGEMENT
    // =========================================================================
    public function assets(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'dashboard');
        $assets = DB::table('asset_items')->get();
        $totalAcquisition = $assets->sum('cost_price');
        $currentBookValue = $assets->sum('current_value');

        return view('modules.assets', compact('school', 'tab', 'assets', 'totalAcquisition', 'currentBookValue'));
    }

    // =========================================================================
    // 13. ENGAGEMENT & CREATIVES
    // =========================================================================
    public function engagement(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'designs');
        $todayMonthDay = now()->format('m-d');
        $studentsToday = Student::whereRaw("strftime('%m-%d', dob) = ?", [$todayMonthDay])->get();
        $staffToday = Staff::whereRaw("strftime('%m-%d', dob) = ?", [$todayMonthDay])->get();

        return view('modules.engagement', compact('school', 'tab', 'studentsToday', 'staffToday'));
    }

    // =========================================================================
    // 14. CCTV LIVE WALL
    // =========================================================================
    public function cctv(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'wall');
        $cameras = DB::table('cctv_cameras')->get();

        return view('modules.cctv', compact('school', 'tab', 'cameras'));
    }

    // =========================================================================
    // 15. ALUMNI
    // =========================================================================
    public function alumni(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'dashboard');
        $members = DB::table('alumni_members')->latest()->get();
        $events = DB::table('alumni_events')->latest()->get();

        return view('modules.alumni', compact('school', 'tab', 'members', 'events'));
    }

    // =========================================================================
    // 16. LABS
    // =========================================================================
    public function labs(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'labs');
        $labs = DB::table('lab_records')->get();
        $sessions = DB::table('lab_sessions')
            ->join('lab_records', 'lab_sessions.lab_id', '=', 'lab_records.id')
            ->select('lab_sessions.*', 'lab_records.name as lab_name')
            ->latest('session_date')
            ->get();
        $incidents = DB::table('lab_incidents')
            ->join('lab_records', 'lab_incidents.lab_id', '=', 'lab_records.id')
            ->select('lab_incidents.*', 'lab_records.name as lab_name')
            ->latest('incident_date')
            ->get();

        return view('modules.labs', compact('school', 'tab', 'labs', 'sessions', 'incidents'));
    }

    // =========================================================================
    // 17. CANTEEN & DIGITAL CAMPUS WALLET — retired
    // =========================================================================
    // The facade POS that lived here (and resources/views/modules/canteen.blade.php)
    // was removed: /school/canteen and /school/modules/canteen both reach the real
    // CanteenController, which has a working till, wallets, stock and refunds.

    // =========================================================================
    // 18. ONLINE COURSES LMS
    // =========================================================================
    public function courses(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'dashboard');
        $courses = DB::table('online_courses')->get();

        return view('modules.courses', compact('school', 'tab', 'courses'));
    }

    // =========================================================================
    // 19. REPORTS & ANALYTICS HUB
    // =========================================================================
    public function reports()
    {
        $school = School::first();
        return view('modules.reports', compact('school'));
    }
}
