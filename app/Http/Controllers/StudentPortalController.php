<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\School;
use App\Models\Student;
use App\Models\UploadedMarksheet;
use App\Services\ReportCardPdfBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentPortalController extends Controller
{
    private function authorizePortalRole($user): void
    {
        if (!$user) {
            abort(403);
        }

        if ($user->isPortalUser()) {
            return;
        }

        if (in_array($user->role_key, ['SUPERADMIN', 'SCHOOL_ADMIN'], true)) {
            return;
        }

        abort(403, 'This portal is intended for Student and Parent accounts.');
    }

    private function resolveAuthorizedStudents(Request $request, $user)
    {
        if ($user->isPortalUser()) {
            return $user->linkedStudents();
        }

        // Admin preview support when ?student_id=... is supplied
        if ($request->filled('student_id')) {
            $st = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'house'])
                ->find($request->integer('student_id'));

            return $st ? collect([$st]) : collect();
        }

        return Student::where('school_id', $user->school_id ?? School::first()?->id ?? 1)
            ->with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'house'])
            ->limit(25)
            ->get();
    }

    private function resolveStudentForUser(Request $request, int $studentId): Student
    {
        $user = $request->user();
        $this->authorizePortalRole($user);

        if ($user->isPortalUser()) {
            $linked = $user->linkedStudents()->firstWhere('id', $studentId);
            if (!$linked) {
                abort(403, 'You can only access progress reports for your own linked student profile.');
            }

            return $linked;
        }

        return Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'house'])
            ->findOrFail($studentId);
    }

    private function ensurePublishedExam(int $examId, int $schoolId): Exam
    {
        $exam = Exam::where('school_id', $schoolId)->findOrFail($examId);
        if (!$exam->is_published) {
            abort(403, 'This examination result has not been published yet.');
        }

        return $exam;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $this->authorizePortalRole($user);

        $school = School::find($user->school_id ?? null) ?? School::first();
        $schoolId = $school?->id ?? 1;

        $students = $this->resolveAuthorizedStudents($request, $user);
        $selectedStudentId = $request->filled('student_id')
            ? (int) $request->get('student_id')
            : ($students->first()?->id);
        $selectedStudent = $selectedStudentId
            ? ($students->firstWhere('id', $selectedStudentId) ?? $students->first())
            : null;

        $publishedExams = Exam::with('academicSession')
            ->where('school_id', $schoolId)
            ->where('is_published', true)
            ->orderBy('start_date', 'desc')
            ->get();

        // Find published Term 1 & Term 2 pairs per academic session for Annual Combined cards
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

        return view('portal.progress_reports', compact(
            'school',
            'user',
            'students',
            'selectedStudent',
            'publishedExams',
            'annualPairs',
            'uploadedMarksheets'
        ));
    }

    private function preparePortalReportData(Request $request, int $studentId, $examId = null): array
    {
        $student = $this->resolveStudentForUser($request, $studentId);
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

        // Double check combined mode only includes published paired Term 1/Term 2 exams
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
        $this->resolveStudentForUser($request, (int) $upload->student_id);

        if (!$upload->is_published) {
            abort(403, 'This marksheet has not been published yet.');
        }

        if (!$upload->file_path || !Storage::disk('public')->exists($upload->file_path)) {
            return redirect()->back()->with('error', 'No marksheet file is attached to this upload.');
        }

        return Storage::disk('public')->download($upload->file_path);
    }
}
