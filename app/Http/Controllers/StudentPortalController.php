<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\CanteenTopup;
use App\Models\CanteenTransaction;
use App\Models\CanteenWallet;
use App\Models\Event;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamSchedule;
use App\Models\FeeChallan;
use App\Models\FeeConcessionRequest;
use App\Models\FeeDiscount;
use App\Models\FeePayment;
use App\Models\GatePass;
use App\Models\HostelAllocation;
use App\Models\Notice;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\OnlinePayment;
use App\Models\School;
use App\Models\SchoolComplianceProfile;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Models\StudentLeaveRequest;
use App\Models\StudentProfileUpdateRequest;
use App\Models\StudyClasswork;
use App\Models\StudyHomework;
use App\Models\StudyHomeworkSubmission;
use App\Models\StudyMaterial;
use App\Models\StudySyllabus;
use App\Models\TimeSlot;
use App\Models\Timetable;
use App\Models\TransportStudentAssignment;
use App\Models\UploadedMarksheet;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\GeminiClient;
use App\Services\Ai\PiiSanitizer;
use App\Services\Fees\ChallanService;
use App\Services\Fees\LateFineCalculator;
use App\Services\Portal\StudentPortalContext;
use App\Services\ReportCardPdfBuilder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentPortalController extends Controller
{
    public function __construct(private StudentPortalContext $context)
    {
    }

    private function portalBootstrap(Request $request): array
    {
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $school = School::find($user->school_id ?? null) ?? School::first();
        $schoolId = (int) ($school?->id ?? 1);
        $students = $this->context->resolveAuthorizedStudents($request, $user);
        $selectedStudent = $this->context->resolveSelectedStudent($request, $user, $students);

        return compact('user', 'school', 'schoolId', 'students', 'selectedStudent');
    }

    private function ensurePublishedExam(int $examId, int $schoolId): Exam
    {
        $exam = Exam::where('school_id', $schoolId)->findOrFail($examId);
        if (!$exam->is_published) {
            abort(403, 'This examination result has not been published yet.');
        }

        return $exam;
    }

    // ───────────────────────── Password & Security ─────────────────────────

    public function editPassword(Request $request)
    {
        $user = $request->user();
        $this->context->authorizePortalRole($user);
        $school = School::find($user->school_id ?? null) ?? School::first();

        return view('portal.change_password', compact('user', 'school'));
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed|different:current_password',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Your current password is incorrect.',
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Your password has been updated successfully.');
    }

    // ───────────────────────── Timetable ─────────────────────────

    public function timetable(Request $request)
    {
        $this->context->ensureModuleEnabled('timetable');
        $ctx = $this->portalBootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];
        $academic = $selectedStudent ? $this->context->classAndSectionFor($selectedStudent) : ['class_id' => null, 'section_id' => null];
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        $timeSlots = TimeSlot::where('school_id', $ctx['schoolId'])
            ->orderBy('sort_order')
            ->get();

        $matrix = [];
        if (!empty($academic['class_id'])) {
            $records = Timetable::with(['subject', 'teacher'])
                ->where('class_id', $academic['class_id'])
                ->when($academic['section_id'], fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $academic['section_id'])->orWhereNull('section_id')))
                ->get();

            foreach ($records as $rec) {
                $matrix[$rec->day_of_week][$rec->time_slot_id] = $rec;
            }
        }

        return view('portal.timetable', array_merge($ctx, compact('academic', 'days', 'timeSlots', 'matrix')));
    }

    // ───────────────────────── Attendance & Leave ─────────────────────────

    public function attendance(Request $request)
    {
        $this->context->ensureModuleEnabled('attendance');
        $ctx = $this->portalBootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];
        $month = $request->input('month', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', (string) $month)) {
            $month = now()->format('Y-m');
        }

        $summary = null;
        $monthlyRecords = collect();
        $leaveRequests = collect();

        if ($selectedStudent) {
            $summary = $this->context->attendanceSummary($selectedStudent);
            $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->toDateString();
            $monthEnd = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->toDateString();

            $monthlyRecords = Attendance::where('student_id', $selectedStudent->id)
                ->where('type', 'student')
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->orderByDesc('date')
                ->get();

            $leaveRequests = StudentLeaveRequest::where('student_id', $selectedStudent->id)
                ->orderByDesc('created_at')
                ->get();
        }

        return view('portal.attendance', array_merge($ctx, compact('month', 'summary', 'monthlyRecords', 'leaveRequests')));
    }

    public function storeLeaveRequest(Request $request)
    {
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'leave_type' => 'required|string|in:Sick,Casual,Family,Emergency,Other',
            'reason' => 'required|string|min:5|max:1000',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('student_leaves/' . $student->id, 'public');
        }

        StudentLeaveRequest::create([
            'school_id' => $student->school_id ?? ($user->school_id ?? 1),
            'student_id' => $student->id,
            'user_id' => $user->id,
            'from_date' => $validated['from_date'],
            'to_date' => $validated['to_date'],
            'leave_type' => $validated['leave_type'],
            'reason' => $validated['reason'],
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
        ]);

        return redirect()->route('portal.attendance', ['student_id' => $student->id])
            ->with('success', 'Leave request submitted and sent for approval.');
    }

    public function downloadLeaveAttachment(Request $request, int $id)
    {
        $this->context->ensureModuleEnabled('attendance');
        $leave = StudentLeaveRequest::findOrFail($id);
        $this->context->resolveStudentForUser($request, (int) $leave->student_id);

        if (!$leave->attachment_path || !Storage::disk('public')->exists($leave->attachment_path)) {
            return back()->with('error', 'No attachment found for this leave request.');
        }

        return Storage::disk('public')->download($leave->attachment_path);
    }

    // ───────────────────────── Homework, Classwork & Study Material ─────────────────────────

    public function academics(Request $request)
    {
        $this->context->ensureModuleEnabled('academics');
        $ctx = $this->portalBootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];
        $academic = $selectedStudent ? $this->context->classAndSectionFor($selectedStudent) : ['class_id' => null, 'section_id' => null];

        $homeworks = collect();
        $submissions = collect();
        $classworks = collect();
        $syllabi = collect();
        $materials = collect();

        if ($selectedStudent && !empty($academic['class_id'])) {
            $classId = $academic['class_id'];
            $sectionId = $academic['section_id'];

            $homeworks = StudyHomework::with(['subject', 'staff', 'material'])
                ->where('school_id', $ctx['schoolId'])
                ->where('school_class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $sectionId)->orWhereNull('section_id')))
                ->orderByDesc('due_date')
                ->get();

            $submissions = StudyHomeworkSubmission::where('student_id', $selectedStudent->id)
                ->whereIn('homework_id', $homeworks->pluck('id')->all() ?: [0])
                ->get()
                ->keyBy('homework_id');

            $classworks = StudyClasswork::with(['subject', 'staff'])
                ->where('school_id', $ctx['schoolId'])
                ->where('school_class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $sectionId)->orWhereNull('section_id')))
                ->orderByDesc('date')
                ->take(20)
                ->get();

            $syllabi = StudySyllabus::with(['subject', 'children', 'materials'])
                ->where('school_id', $ctx['schoolId'])
                ->where('school_class_id', $classId)
                ->whereNull('parent_id')
                ->orderBy('order_no')
                ->get();

            $materials = StudyMaterial::with(['subject', 'staff'])
                ->where('school_id', $ctx['schoolId'])
                ->where('school_class_id', $classId)
                ->orderByDesc('id')
                ->get();
        }

        return view('portal.academics', array_merge($ctx, compact('academic', 'homeworks', 'submissions', 'classworks', 'syllabi', 'materials')));
    }

    public function submitHomework(Request $request, int $id)
    {
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        if ($user->isParent()) {
            abort(403, 'Parents can monitor homework status, but only the student account can submit assignments.');
        }

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png,zip|max:5120',
            'remarks' => 'nullable|string|max:500',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        $academic = $this->context->classAndSectionFor($student);

        $homework = StudyHomework::where('school_id', $student->school_id ?? 1)
            ->findOrFail($id);

        if ((int) $homework->school_class_id !== (int) $academic['class_id']) {
            abort(403, 'This homework assignment does not belong to your class.');
        }

        $file = $request->file('file');
        $path = $file->store('homework_submissions/' . $student->id, 'public');

        StudyHomeworkSubmission::updateOrCreate(
            ['homework_id' => $homework->id, 'student_id' => $student->id],
            [
                'submitted_at' => now(),
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'remarks' => $validated['remarks'] ?? null,
                'status' => 'submitted',
            ]
        );

        return redirect()->route('portal.academics', ['student_id' => $student->id])
            ->with('success', 'Homework submitted successfully.');
    }

    public function downloadMaterial(Request $request, int $id)
    {
        $this->context->ensureModuleEnabled('academics');
        $ctx = $this->portalBootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];
        if (!$selectedStudent) {
            abort(403);
        }

        $academic = $this->context->classAndSectionFor($selectedStudent);
        $material = StudyMaterial::where('school_id', $ctx['schoolId'])->findOrFail($id);

        if ($material->school_class_id && (int) $material->school_class_id !== (int) $academic['class_id']) {
            abort(403, 'You can only download study materials assigned to your class.');
        }

        if ($material->file_path && Storage::disk('public')->exists($material->file_path)) {
            return Storage::disk('public')->download($material->file_path, $material->file_name ?: basename($material->file_path));
        }

        if ($material->content_link) {
            return redirect()->away($material->content_link);
        }

        return back()->with('error', 'No downloadable file is attached to this material.');
    }

    public function downloadHomeworkFile(Request $request, int $id)
    {
        $this->context->ensureModuleEnabled('academics');
        $ctx = $this->portalBootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];
        if (!$selectedStudent) {
            abort(403);
        }

        $academic = $this->context->classAndSectionFor($selectedStudent);
        $homework = StudyHomework::where('school_id', $ctx['schoolId'])->findOrFail($id);

        if ((int) $homework->school_class_id !== (int) $academic['class_id']) {
            abort(403, 'You can only download homework files assigned to your class.');
        }

        if ($homework->file_path && Storage::disk('public')->exists($homework->file_path)) {
            return Storage::disk('public')->download($homework->file_path);
        }

        if ($homework->study_material_id) {
            return redirect()->route('portal.material.download', [
                'id' => $homework->study_material_id,
                'student_id' => $selectedStudent->id,
            ]);
        }

        return back()->with('error', 'No attachment is linked to this homework assignment.');
    }

    // ───────────────────────── Online Exams (CBT) ─────────────────────────

    public function onlineExams(Request $request)
    {
        $this->context->ensureModuleEnabled('online_exams');
        $ctx = $this->portalBootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];
        $academic = $selectedStudent ? $this->context->classAndSectionFor($selectedStudent) : ['class_id' => null, 'section_id' => null];

        $exams = collect();
        $attempts = collect();

        if ($selectedStudent && !empty($academic['class_id'])) {
            $exams = OnlineExam::with(['subject', 'schoolClass'])
                ->withCount('questions')
                ->where('school_id', $ctx['schoolId'])
                ->where('school_class_id', $academic['class_id'])
                ->when($academic['section_id'], fn ($q) => $q->where(fn ($sq) => $sq->where('section_id', $academic['section_id'])->orWhereNull('section_id')))
                ->whereIn('status', ['published', 'active', 'Published', 'Active', 'completed', 'Completed'])
                ->orderByDesc('start_time')
                ->get();

            $attempts = OnlineExamAttempt::where('student_id', $selectedStudent->id)
                ->whereIn('online_exam_id', $exams->pluck('id')->all() ?: [0])
                ->orderByDesc('id')
                ->get()
                ->keyBy('online_exam_id');
        }

        return view('portal.online_exams', array_merge($ctx, compact('academic', 'exams', 'attempts')));
    }

    public function takeOnlineExam(Request $request, int $id)
    {
        $this->context->ensureModuleEnabled('online_exams');
        $ctx = $this->portalBootstrap($request);
        if ($ctx['user']->isParent()) {
            abort(403, 'Parents can review exam schedules and results, but only the student account can take online exams.');
        }
        $selectedStudent = $ctx['selectedStudent'];
        if (!$selectedStudent) {
            abort(403, 'No linked student profile found.');
        }

        $academic = $this->context->classAndSectionFor($selectedStudent);
        $exam = OnlineExam::with(['schoolClass', 'subject', 'questions'])
            ->where('school_id', $ctx['schoolId'])
            ->findOrFail($id);

        if ((int) $exam->school_class_id !== (int) $academic['class_id']) {
            abort(403, 'This online exam is not assigned to your class.');
        }

        if ($exam->start_time && now()->lt($exam->start_time)) {
            return redirect()->route('portal.online-exams', ['student_id' => $selectedStudent->id])
                ->with('error', 'This exam has not started yet.');
        }
        if ($exam->end_time && now()->gt($exam->end_time)) {
            return redirect()->route('portal.online-exams', ['student_id' => $selectedStudent->id])
                ->with('error', 'The exam window has already closed.');
        }

        $existingAttempt = OnlineExamAttempt::where('online_exam_id', $exam->id)
            ->where('student_id', $selectedStudent->id)
            ->first();

        if ($existingAttempt) {
            return redirect()->route('portal.online-exams.result', $existingAttempt->id);
        }

        $sessionKey = "portal_exam_start_{$exam->id}_{$selectedStudent->id}";
        if (!$request->session()->has($sessionKey)) {
            $request->session()->put($sessionKey, now()->toIso8601String());
        }

        $questions = $exam->randomize_questions ? $exam->questions->shuffle() : $exam->questions;

        return view('portal.online_exam_take', array_merge($ctx, compact('exam', 'questions')));
    }

    public function submitOnlineExam(Request $request, int $id)
    {
        $this->context->ensureModuleEnabled('online_exams');
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        if ($user->isParent()) {
            abort(403, 'Only the student account can submit an online exam.');
        }

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'answers' => 'nullable|array',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        $academic = $this->context->classAndSectionFor($student);

        $exam = OnlineExam::with('questions')
            ->where('school_id', $student->school_id ?? 1)
            ->findOrFail($id);

        if ((int) $exam->school_class_id !== (int) $academic['class_id']) {
            abort(403, 'This online exam is not assigned to your class.');
        }

        $existingAttempt = OnlineExamAttempt::where('online_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existingAttempt) {
            return redirect()->route('portal.online-exams.result', $existingAttempt->id);
        }

        $answers = $validated['answers'] ?? [];
        $totalQuestions = $exam->questions->count();
        $totalAnswered = 0;

        $correctCount = 0;
        $incorrectCount = 0;
        $scoreObtained = 0.0;
        $detailedResults = [];

        foreach ($exam->questions as $q) {
            $qMarks = (float) ($q->pivot->marks ?? $q->marks ?? 1);
            $rawSelected = $answers[$q->id] ?? null;
            $expected = array_values(array_map('strval', (array) ($q->correct_answers ?? [])));

            $isAnswered = is_array($rawSelected)
                ? count(array_filter($rawSelected, fn ($v) => $v !== null && $v !== '')) > 0
                : ($rawSelected !== null && $rawSelected !== '');

            $isCorrect = false;
            $marksAwarded = 0.0;

            if ($isAnswered) {
                $totalAnswered++;
                if ($q->question_type === 'multiple_choice' || is_array($rawSelected)) {
                    $picked = array_values(array_map('strval', (array) $rawSelected));
                    sort($picked);
                    $sortedExpected = $expected;
                    sort($sortedExpected);
                    $isCorrect = !empty($sortedExpected) && $picked === $sortedExpected;
                } else {
                    $correct = $expected[0] ?? null;
                    $isCorrect = $correct !== null && strcasecmp(trim((string) $rawSelected), trim((string) $correct)) === 0;
                }

                if ($isCorrect) {
                    $correctCount++;
                    $marksAwarded = $qMarks;
                    $scoreObtained += $qMarks;
                } else {
                    $incorrectCount++;
                    if ($exam->negative_marking) {
                        $marksAwarded = -abs((float) $exam->negative_mark_rate);
                        $scoreObtained -= abs((float) $exam->negative_mark_rate);
                    }
                }
            }

            $detailedResults[$q->id] = [
                'selected' => $rawSelected,
                'is_correct' => $isCorrect,
                'marks_awarded' => $marksAwarded,
            ];
        }

        $sessionKey = "portal_exam_start_{$exam->id}_{$student->id}";
        $startedAtRaw = $request->session()->pull($sessionKey);
        $startedAt = $startedAtRaw ? Carbon::parse($startedAtRaw) : now();

        $totalMarks = (float) ($exam->total_marks > 0 ? $exam->total_marks : max(1, $totalQuestions));
        $finalScore = max(0, round($scoreObtained, 2));
        $percentage = round(($finalScore / $totalMarks) * 100, 1);
        $status = $percentage >= (float) ($exam->passing_percentage ?? 33) ? 'Passed' : 'Failed';

        $attempt = OnlineExamAttempt::create([
            'school_id' => $exam->school_id ?? ($student->school_id ?? 1),
            'online_exam_id' => $exam->id,
            'student_id' => $student->id,
            'started_at' => $startedAt,
            'submitted_at' => now(),
            'total_questions' => $totalQuestions,
            'total_answered' => $totalAnswered,
            'correct_answers_count' => $correctCount,
            'incorrect_answers_count' => $incorrectCount,
            'score_obtained' => $finalScore,
            'percentage' => max(0, $percentage),
            'status' => $status,
            'student_answers' => $detailedResults,
        ]);

        return redirect()->route('portal.online-exams.result', $attempt->id)
            ->with('success', "Exam submitted! Score: {$finalScore}/{$totalMarks} ({$percentage}%) - {$status}");
    }

    public function onlineExamResult(Request $request, int $attemptId)
    {
        $ctx = $this->portalBootstrap($request);
        $attempt = OnlineExamAttempt::with(['exam.questions', 'exam.subject'])->findOrFail($attemptId);
        $student = $this->context->resolveStudentForUser($request, (int) $attempt->student_id);

        return view('portal.online_exam_result', array_merge($ctx, compact('attempt', 'student')));
    }

    // ───────────────────────── Exam Date Sheet & Admit Card ─────────────────────────

    public function examSchedule(Request $request)
    {
        $this->context->ensureModuleEnabled('progress_reports');
        $ctx = $this->portalBootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];
        $academic = $selectedStudent ? $this->context->classAndSectionFor($selectedStudent) : ['class_id' => null];

        $exams = Exam::with('academicSession')
            ->where('school_id', $ctx['schoolId'])
            ->orderByDesc('start_date')
            ->get();

        $schedulesByExam = collect();
        if ($selectedStudent && !empty($academic['class_id']) && $exams->isNotEmpty()) {
            $schedulesByExam = ExamSchedule::with('subject')
                ->whereIn('exam_id', $exams->pluck('id'))
                ->where('class_id', $academic['class_id'])
                ->orderBy('exam_date')
                ->get()
                ->groupBy('exam_id');
        }

        return view('portal.exam_schedule', array_merge($ctx, compact('academic', 'exams', 'schedulesByExam')));
    }

    public function admitCard(Request $request, $studentId, $examId = null)
    {
        $this->context->ensureModuleEnabled('progress_reports');
        $student = $this->context->resolveStudentForUser($request, (int) $studentId);
        $school = School::find($student->school_id ?? null) ?? School::first();
        $schoolId = (int) ($school?->id ?? 1);

        $exam = $examId
            ? Exam::with('academicSession')->where('school_id', $schoolId)->findOrFail($examId)
            : Exam::with('academicSession')->where('school_id', $schoolId)->orderByDesc('start_date')->first();

        $compliance = SchoolComplianceProfile::where('school_id', $schoolId)->first();
        $academic = $this->context->classAndSectionFor($student);

        $schedules = ($exam && !empty($academic['class_id']))
            ? ExamSchedule::where('exam_id', $exam->id)
                ->where('class_id', $academic['class_id'])
                ->with('subject')
                ->orderBy('exam_date')
                ->get()
            : collect();

        $format = in_array($request->get('format'), ['compact', 'detailed'], true)
            ? $request->get('format')
            : 'compact';

        $prefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) ($school?->code ?? 'SCH'))) ?: 'SCH';
        $admitCardNo = sprintf('%s-ADM-%s-%04d', $prefix, $exam ? date('Y', strtotime((string) ($exam->start_date ?? 'now'))) : date('Y'), $student->id);
        $cards = [[
            'student' => $student,
            'schedules' => $schedules,
            'admitCardNo' => $admitCardNo,
        ]];

        return view('exams.admit_card_print', compact(
            'school',
            'compliance',
            'student',
            'exam',
            'schedules',
            'format',
            'admitCardNo',
            'cards'
        ));
    }

    // ───────────────────────── Fees, Live Fine, Challans & Online Payment ─────────────────────────

    public function fees(Request $request, LateFineCalculator $fines)
    {
        $this->context->ensureModuleEnabled('fees');
        $ctx = $this->portalBootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];

        $feeSummary = null;
        $payments = collect();
        $challans = collect();
        $onlinePayments = collect();
        $fineMap = [];
        $liveFineTotal = 0.0;
        $challanBankReady = !empty(config('fees.challan_bank.name')) && !empty(config('fees.challan_bank.account'));
        $activeDiscounts = FeeDiscount::where('is_active', true)->orderBy('name')->get()->filter->isUsable()->values();
        $concessionRequests = collect();

        if ($selectedStudent) {
            $feeSummary = $this->context->feeSummary($selectedStudent);
            foreach ($feeSummary['allocations'] ?? [] as $al) {
                $due = $fines->due($al);
                $fineMap[$al->id] = $due;
                $liveFineTotal += $due;
            }
            $feeSummary['fine_due'] = round($liveFineTotal, 2);

            $payments = FeePayment::withVoided()
                ->with(['items.allocation.feeMaster.feeType.feeGroup'])
                ->where('student_id', $selectedStudent->id)
                ->orderByDesc('payment_date')
                ->orderByDesc('id')
                ->get();

            $challans = FeeChallan::where('student_id', $selectedStudent->id)
                ->orderByDesc('id')
                ->get();

            $onlinePayments = OnlinePayment::where('student_id', $selectedStudent->id)
                ->orderByDesc('id')
                ->take(10)
                ->get();

            $concessionRequests = FeeConcessionRequest::with('discount')
                ->where('student_id', $selectedStudent->id)
                ->orderByDesc('id')
                ->take(10)
                ->get();
        }

        return view('portal.fees', array_merge($ctx, compact(
            'feeSummary',
            'payments',
            'challans',
            'onlinePayments',
            'fineMap',
            'challanBankReady',
            'activeDiscounts',
            'concessionRequests'
        )));
    }

    public function generateChallan(Request $request, ChallanService $challanService)
    {
        $this->context->ensureModuleEnabled('fees');
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $validated = $request->validate([
            'student_id' => 'required|integer',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        $challan = $challanService->generate($student, null, now()->addDays(7), $user->id);

        return redirect()->route('portal.fees', ['student_id' => $student->id])
            ->with('success', "Bank Challan {$challan->challan_no} generated for ₹" . number_format((float) $challan->amount, 2) . '.');
    }

    public function printChallan(Request $request, int $id)
    {
        $this->context->ensureModuleEnabled('fees');
        $ctx = $this->portalBootstrap($request);
        $challan = FeeChallan::with(['student.latestEnrollment.schoolClass', 'student.latestEnrollment.section', 'student.guardian'])->findOrFail($id);
        $this->context->resolveStudentForUser($request, (int) $challan->student_id);

        $lines = StudentFeeAllocation::with('feeMaster.feeType')
            ->whereIn('id', array_keys($challan->itemLines()) ?: [0])
            ->get()
            ->map(fn ($a) => [
                'name' => $a->feeMaster?->feeType?->name ?? 'Fee',
                'amount' => (float) ($challan->itemLines()[$a->id] ?? 0),
            ]);

        return view('fees.challan_print', [
            'school' => $ctx['school'],
            'challan' => $challan,
            'lines' => $lines,
        ]);
    }

    public function initiateOnlinePayment(Request $request)
    {
        $this->context->ensureModuleEnabled('fees');
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'payment_mode' => 'nullable|string|in:UPI,Card,NetBanking',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        $outstanding = StudentFeeAllocation::where('student_id', $student->id)
            ->whereIn('status', StudentFeeAllocation::OUTSTANDING)
            ->get()
            ->filter(fn ($a) => $a->balance > 0);

        if ($outstanding->isEmpty()) {
            return back()->withErrors(['payment' => 'No unpaid fee dues found to initiate an online payment.']);
        }

        $items = $outstanding->mapWithKeys(fn ($a) => [$a->id => $a->balance])->all();
        $totalAmount = round(array_sum($items), 2);
        $orderId = 'ORD-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(5));

        OnlinePayment::create([
            'school_id' => $student->school_id ?? 1,
            'student_id' => $student->id,
            'order_id' => $orderId,
            'amount' => $totalAmount,
            'gateway_charge' => 0,
            'gateway' => 'Portal Checkout',
            'payment_mode' => $validated['payment_mode'] ?? 'UPI',
            'status' => 'Pending',
            'payment_date' => now(),
            'items' => json_encode($items),
        ]);

        return redirect()->route('portal.fees', ['student_id' => $student->id])
            ->with('success', "Online payment order {$orderId} (₹" . number_format($totalAmount, 2) . ") initiated. Receipt will appear automatically once gateway confirms payment.");
    }

    public function feeReceipt(Request $request, int $id)
    {
        $ctx = $this->portalBootstrap($request);
        $payment = FeePayment::withVoided()->with([
            'student.latestEnrollment.schoolClass',
            'student.latestEnrollment.section',
            'student.guardian',
            'allocation.feeMaster.feeType.feeGroup',
            'items.allocation.feeMaster.feeType.feeGroup',
        ])->findOrFail($id);

        $student = $this->context->resolveStudentForUser($request, (int) $payment->student_id);
        $splits = DB::table('fee_payment_splits')->where('fee_payment_id', $id)->get();

        $lines = collect();
        foreach ($payment->items as $item) {
            $name = $item->allocation?->feeMaster?->feeType?->name ?? 'Fee';
            $group = $item->allocation?->feeMaster?->feeType?->feeGroup?->name ?? '—';
            if ((float) $item->amount > 0) {
                $lines->push(['name' => $name, 'group' => $group, 'amount' => (float) $item->amount]);
            }
            if ((float) $item->fine > 0) {
                $lines->push(['name' => "Late fine – {$name}", 'group' => $group, 'amount' => (float) $item->fine]);
            }
        }
        if ((float) $payment->advance_amount > 0) {
            $lines->push(['name' => 'Advance kept as fee credit', 'group' => 'Credit', 'amount' => (float) $payment->advance_amount]);
        }
        if ($lines->isEmpty()) {
            $lines = collect([[
                'name' => $payment->allocation?->feeMaster?->feeType?->name ?? 'School Fee',
                'group' => $payment->allocation?->feeMaster?->feeType?->feeGroup?->name ?? '—',
                'amount' => (float) $payment->amount_paid,
            ]]);
        }

        return view('portal.fee_receipt', array_merge($ctx, compact('payment', 'student', 'splits', 'lines')));
    }

    // ───────────────────────── Notices, Campus & Profile ─────────────────────────

    public function notices(Request $request)
    {
        $this->context->ensureModuleEnabled('notices');
        $ctx = $this->portalBootstrap($request);

        $notices = Notice::where('school_id', $ctx['schoolId'])
            ->where('is_active', true)
            ->whereIn('target_role', ['all', 'students', 'parents'])
            ->orderByDesc('published_date')
            ->get();

        $events = Event::where('school_id', $ctx['schoolId'])
            ->orderBy('event_date')
            ->get();

        return view('portal.notices', array_merge($ctx, compact('notices', 'events')));
    }

    public function campus(Request $request)
    {
        $this->context->ensureModuleEnabled('campus');
        $ctx = $this->portalBootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];
        $academic = $selectedStudent ? $this->context->classAndSectionFor($selectedStudent) : [];

        $transportAssignment = null;
        $hostelAllocation = null;
        $canteenWallet = null;
        $canteenTransactions = collect();
        $canteenTopups = collect();
        $gatePasses = collect();

        if ($selectedStudent) {
            $transportAssignment = TransportStudentAssignment::with(['route.vehicle', 'stop'])
                ->where('student_id', $selectedStudent->id)
                ->where('status', 'Active')
                ->latest('id')
                ->first();

            $hostelAllocation = HostelAllocation::with(['room.hostel', 'room.roomType'])
                ->where('student_id', $selectedStudent->id)
                ->where('status', 'Active')
                ->latest('id')
                ->first();

            if ($this->context->portalModules()['canteen'] ?? true) {
                $canteenWallet = CanteenWallet::where('holder_type', 'student')
                    ->where('holder_id', $selectedStudent->id)
                    ->first();
                if ($canteenWallet) {
                    $canteenTransactions = CanteenTransaction::where('wallet_id', $canteenWallet->id)
                        ->orderByDesc('id')
                        ->take(10)
                        ->get();
                    $canteenTopups = CanteenTopup::where('wallet_id', $canteenWallet->id)
                        ->orderByDesc('id')
                        ->take(10)
                        ->get();
                }
            }

            $gatePasses = GatePass::where('school_id', $ctx['schoolId'])
                ->where(function ($q) use ($selectedStudent) {
                    $q->where('student_id', $selectedStudent->id)
                      ->orWhere('visitor_name', 'like', '%' . $selectedStudent->first_name . '%');
                })
                ->orderByDesc('id')
                ->take(10)
                ->get();
        }

        return view('portal.campus', array_merge($ctx, compact(
            'academic',
            'transportAssignment',
            'hostelAllocation',
            'canteenWallet',
            'canteenTransactions',
            'canteenTopups',
            'gatePasses'
        )));
    }

    public function updateCanteenLimit(Request $request)
    {
        $this->context->ensureModuleEnabled('canteen');
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'parent_daily_limit' => 'required|numeric|min:0|max:5000',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        $wallet = CanteenWallet::where('holder_type', 'student')
            ->where('holder_id', $student->id)
            ->firstOrFail();

        $wallet->update([
            'parent_daily_limit' => $validated['parent_daily_limit'],
        ]);

        return redirect()->route('portal.campus', ['student_id' => $student->id])
            ->with('success', 'Canteen daily spending limit updated.');
    }

    public function profile(Request $request)
    {
        $ctx = $this->portalBootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];
        $academic = $selectedStudent ? $this->context->classAndSectionFor($selectedStudent) : [];

        $updateRequests = $selectedStudent
            ? StudentProfileUpdateRequest::where('student_id', $selectedStudent->id)->orderByDesc('id')->get()
            : collect();

        return view('portal.profile', array_merge($ctx, compact('academic', 'updateRequests')));
    }

    public function storeProfileUpdateRequest(Request $request)
    {
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'field_group' => 'required|string|in:contact,address,medical,other',
            'requested_phone' => 'nullable|string|max:30',
            'requested_email' => 'nullable|email|max:150',
            'requested_address' => 'nullable|string|max:500',
            'requested_details' => 'nullable|string|max:500',
            'reason' => 'required|string|min:5|max:500',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);

        $changes = array_filter([
            'phone' => $validated['requested_phone'] ?? null,
            'email' => $validated['requested_email'] ?? null,
            'address' => $validated['requested_address'] ?? null,
            'details' => $validated['requested_details'] ?? null,
        ], fn ($v) => $v !== null && trim((string) $v) !== '');

        if (empty($changes)) {
            return back()->withErrors(['requested_details' => 'Please enter at least one updated detail to request.'])->withInput();
        }

        StudentProfileUpdateRequest::create([
            'school_id' => $student->school_id ?? ($user->school_id ?? 1),
            'student_id' => $student->id,
            'user_id' => $user->id,
            'field_group' => $validated['field_group'],
            'requested_changes' => $changes,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return redirect()->route('portal.profile', ['student_id' => $student->id])
            ->with('success', 'Profile update request submitted. School admin will review it shortly.');
    }

    // ───────────────────────── Progress Reports & AI Helper ─────────────────────────

    public function index(Request $request)
    {
        $this->context->ensureModuleEnabled('progress_reports');
        $ctx = $this->portalBootstrap($request);
        $schoolId = $ctx['schoolId'];
        $selectedStudent = $ctx['selectedStudent'];

        $publishedExams = Exam::with('academicSession')
            ->where('school_id', $schoolId)
            ->where('is_published', true)
            ->orderBy('start_date', 'desc')
            ->get();

        $annualPairs = $publishedExams
            ->groupBy('session_id')
            ->map(function ($group) {
                $t1 = $group->firstWhere('term', 'Term 1');
                $t2 = $group->firstWhere('term', 'Term 2');

                return ($t1 && $t2) ? ['term1' => $t1, 'term2' => $t2, 'session' => $t2->academicSession ?? $t1->academicSession] : null;
            })
            ->filter()
            ->values();

        $uploadedMarksheets = $selectedStudent
            ? UploadedMarksheet::with('exam')
                ->where('student_id', $selectedStudent->id)
                ->where('is_published', true)
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('portal.progress_reports', array_merge($ctx, compact(
            'publishedExams',
            'annualPairs',
            'uploadedMarksheets'
        )));
    }

    private function preparePortalReportData(Request $request, int $studentId, $examId = null): array
    {
        $student = $this->context->resolveStudentForUser($request, $studentId);
        $schoolId = (int) ($student->school_id ?? School::first()?->id ?? 1);

        $term1Id = $request->filled('term1_exam_id') ? (int) $request->get('term1_exam_id') : null;
        $term2Id = $request->filled('term2_exam_id') ? (int) $request->get('term2_exam_id') : null;

        if ($term1Id) {
            $this->ensurePublishedExam($term1Id, $schoolId);
        }
        if ($term2Id) {
            $this->ensurePublishedExam($term2Id, $schoolId);
        }

        $baseExam = $examId
            ? $this->ensurePublishedExam((int) $examId, $schoolId)
            : Exam::where('school_id', $schoolId)->where('is_published', true)->orderBy('start_date', 'desc')->first();

        if (!$baseExam && !$term1Id && !$term2Id) {
            abort(404, 'No published examination results found.');
        }

        $singleOnly = $request->boolean('single') || (!$term1Id && !$term2Id);
        $data = app(ExamController::class)->buildSingleStudentReportViewData(
            $request,
            $student,
            $baseExam,
            $term1Id,
            $term2Id,
            $singleOnly
        );

        if (!empty($data['term1Exam']) && !$data['term1Exam']->is_published) {
            abort(403, 'Term 1 result has not been published yet.');
        }
        if (!empty($data['term2Exam']) && !$data['term2Exam']->is_published) {
            abort(403, 'Term 2 result has not been published yet.');
        }

        $pdfParams = array_filter([
            'student_id' => $student->id,
            'exam_id' => $examId ?? $baseExam?->id,
            'term1_exam_id' => $term1Id,
            'term2_exam_id' => $term2Id,
            'single' => (!$term1Id && !$term2Id) ? 1 : null,
        ], fn ($v) => $v !== null);

        $data['portalMode'] = true;
        $data['pdfDownloadUrl'] = route('portal.progress-reports.pdf', $pdfParams);
        $data['backUrl'] = route('portal.progress-reports.index', ['student_id' => $student->id]);

        return $data;
    }

    public function show(Request $request, $studentId, $examId = null)
    {
        $data = $this->preparePortalReportData($request, (int) $studentId, $examId);

        return view('exams.report_card', $data);
    }

    public function downloadPdf(Request $request, ReportCardPdfBuilder $pdfBuilder, $studentId, $examId = null)
    {
        $data = $this->preparePortalReportData($request, (int) $studentId, $examId);
        $student = $data['cards'][0]['student'];

        $pdf = $pdfBuilder->build(
            $data['cards'],
            $data['school'],
            $data['compliance'],
            $data['grades'],
            $data['exam'],
            $data['sessionName'],
            $data['isCombined'],
            $data['t1Weight'],
            $data['t2Weight']
        );

        $slug = Str::slug($student->admission_number . '_' . $student->full_name);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="progress_report_' . $slug . '.pdf"',
        ]);
    }

    public function downloadUploaded(Request $request, int $id)
    {
        $upload = UploadedMarksheet::findOrFail($id);
        $this->context->resolveStudentForUser($request, (int) $upload->student_id);

        if (!$upload->is_published) {
            abort(403, 'This marksheet has not been published yet.');
        }

        if (!$upload->file_path || !Storage::disk('public')->exists($upload->file_path)) {
            return redirect()->back()->with('error', 'No marksheet file is attached to this upload.');
        }

        return Storage::disk('public')->download($upload->file_path);
    }

    /**
     * Scoped read-only AI Helper for Student / Parent Portal.
     */
    public function aiHelper(Request $request, GeminiClient $gemini, AiUsageTracker $tracker)
    {
        $this->context->ensureModuleEnabled('ai_helper');
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $validated = $request->validate([
            'message' => 'required|string|max:1000',
            'student_id' => 'nullable|integer',
            'exam_id' => 'nullable|integer',
        ]);

        if (!empty($validated['student_id'])) {
            $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        } else {
            $student = $this->context->resolveAuthorizedStudents($request, $user)->first();
            if (!$student) {
                abort(403, 'No linked student profile found for your account.');
            }
        }

        $schoolId = (int) ($student->school_id ?? School::first()?->id ?? 1);

        if (!empty($validated['exam_id'])) {
            $this->ensurePublishedExam((int) $validated['exam_id'], $schoolId);
        }

        if (!$gemini->isAvailable()) {
            return response()->json([
                'ok' => false,
                'message' => 'AI Helper is currently disabled or not configured.',
            ], 503);
        }

        if (!$tracker->hasRemainingQuota($user)) {
            return response()->json([
                'ok' => false,
                'message' => 'Daily AI usage quota reached. Please try again tomorrow.',
            ], 429);
        }

        $attRows = Attendance::where('student_id', $student->id)
            ->where('type', 'student')
            ->get(['date', 'status']);
        $totalMarked = $attRows->count();
        $presentCount = $attRows->whereIn('status', ['present', 'late'])->count();
        $absentCount = $attRows->where('status', 'absent')->count();

        $publishedExamsQuery = Exam::where('school_id', $schoolId)
            ->where('is_published', true)
            ->orderBy('start_date', 'desc');
        if (!empty($validated['exam_id'])) {
            $publishedExamsQuery->where('id', (int) $validated['exam_id']);
        }
        $publishedExams = $publishedExamsQuery->take(5)->get(['id', 'name', 'type', 'term', 'start_date']);
        $publishedExamIds = $publishedExams->pluck('id')->all();

        $marksData = [];
        if (!empty($publishedExamIds)) {
            $marks = ExamMark::with(['schedule.exam', 'schedule.subject'])
                ->where('student_id', $student->id)
                ->whereHas('schedule', fn ($q) => $q->whereIn('exam_id', $publishedExamIds))
                ->get();

            foreach ($marks as $m) {
                $sch = $m->schedule;
                if (!$sch || !$sch->exam || !$sch->exam->is_published) {
                    continue;
                }
                $marksData[] = [
                    'exam' => $sch->exam->name,
                    'term' => $sch->exam->term,
                    'subject' => $sch->subject?->name ?? 'Subject',
                    'marks_obtained' => (float) $m->marks_obtained,
                    'max_marks' => (float) $sch->max_marks,
                    'grade' => $m->grade,
                    'remarks' => $m->remarks ? PiiSanitizer::scrub((string) $m->remarks) : null,
                ];
            }
        }

        $notices = Notice::where('school_id', $schoolId)
            ->where('is_active', true)
            ->whereDate('published_date', '<=', now()->toDateString())
            ->whereIn('target_role', ['all', 'students', 'parents'])
            ->orderByDesc('published_date')
            ->take(5)
            ->get(['title', 'description', 'published_date'])
            ->map(fn ($n) => [
                'title' => PiiSanitizer::scrub((string) $n->title),
                'summary' => Str::limit(PiiSanitizer::scrub((string) $n->description), 200),
                'published_date' => (string) $n->published_date,
            ])->values()->all();

        $enrollment = $student->latestEnrollment;
        $contextPayload = [
            'student' => [
                'first_name' => $student->first_name,
                'class' => $enrollment?->schoolClass?->name ?? null,
                'section' => $enrollment?->section?->name ?? null,
            ],
            'attendance_summary' => [
                'total_marked_days' => $totalMarked,
                'present_days' => $presentCount,
                'absent_days' => $absentCount,
                'attendance_percent' => $totalMarked > 0 ? round(($presentCount / $totalMarked) * 100, 1) : null,
            ],
            'published_exams' => $publishedExams->map(fn ($e) => [
                'name' => $e->name,
                'term' => $e->term,
                'type' => $e->type,
                'start_date' => (string) $e->start_date,
            ])->values()->all(),
            'published_subject_marks' => $marksData,
            'school_notices' => $notices,
        ];

        $question = PiiSanitizer::scrub((string) $validated['message']);

        $prompt = "You are a helpful, friendly, strictly READ-ONLY Student & Parent Portal Assistant.\n"
            . "SECURITY & ACCURACY RULES:\n"
            . "1. Answer using ONLY the verified JSON data below for this single linked student.\n"
            . "2. Never invent marks, percentages, attendance counts, or dates.\n"
            . "3. If asked about unpublished exam results, other students, school-wide finances/collections, staff salaries, or admin settings, reply clearly that you can only view published progress reports, attendance, and student/parent notices for the linked student.\n"
            . "4. Provide encouraging study tips if asked how to improve in a weak subject shown in published_subject_marks.\n\n"
            . "Verified Student Context JSON:\n" . json_encode($contextPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n"
            . "User Question:\n{$question}";

        $start = microtime(true);
        try {
            $result = $gemini->generateText($prompt, [
                'thinking_level' => 'MINIMAL',
                'max_output_tokens' => 700,
            ]);
            $latencyMs = (int) round((microtime(true) - $start) * 1000);

            $tracker->record(
                $user,
                'portal',
                'portal_ai_helper',
                $result['model'] ?? config('services.gemini.model', 'gemini-3.5-flash-lite'),
                $result['usage'] ?? [],
                $latencyMs,
                'success'
            );

            return response()->json([
                'ok' => true,
                'reply' => trim((string) ($result['text'] ?? '')),
                'student_id' => $student->id,
                'model' => $result['model'] ?? null,
            ]);
        } catch (\Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $start) * 1000);
            $tracker->record(
                $user,
                'portal',
                'portal_ai_helper',
                (string) config('services.gemini.model', 'gemini-3.5-flash-lite'),
                [],
                $latencyMs,
                'error',
                $e->getMessage()
            );

            return response()->json([
                'ok' => false,
                'message' => 'AI Helper failed: ' . $e->getMessage(),
            ], 502);
        }
    }
}
