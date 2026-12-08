<?php

namespace App\Http\Controllers;

use App\Models\CertificateRequest;
use App\Models\Complaint;
use App\Models\CourseCertificate;
use App\Models\CourseEnrolment;
use App\Models\GalleryAlbum;
use App\Models\HpcCard;
use App\Models\InventoryIssuedItem;
use App\Models\IssuedCertificate;
use App\Models\LabIssue;
use App\Models\PtmAttendance;
use App\Models\PtmMeeting;
use App\Models\School;
use App\Models\StudentBehavior;
use App\Models\StudentDocument;
use App\Models\Survey;
use App\Models\SurveyAnswer;
use App\Models\SurveyResponse;
use App\Services\Portal\StudentPortalContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Handles extended Student & Parent Portal modules:
 * Courses/LMS, PTM meetings, Surveys, Helpdesk Complaints,
 * Behavior/HPC, Documents, Library/Lab issues, and Photo Gallery.
 */
class PortalServicesController extends Controller
{
    public function __construct(private StudentPortalContext $context)
    {
    }

    private function bootstrap(Request $request): array
    {
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $school = School::find($user->school_id ?? null) ?? School::first();
        $schoolId = (int) ($school?->id ?? 1);
        $students = $this->context->resolveAuthorizedStudents($request, $user);
        $selectedStudent = $this->context->resolveSelectedStudent($request, $user, $students);

        return compact('user', 'school', 'schoolId', 'students', 'selectedStudent');
    }

    public function courses(Request $request)
    {
        $this->context->ensureModuleEnabled('courses');
        $ctx = $this->bootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];

        $enrolments = collect();
        $certificates = collect();

        if ($selectedStudent) {
            $enrolments = CourseEnrolment::with(['course.category', 'course.sections'])
                ->where('student_id', $selectedStudent->id)
                ->orderByDesc('id')
                ->get();

            $certificates = CourseCertificate::with('course')
                ->where('student_id', $selectedStudent->id)
                ->orderByDesc('issued_at')
                ->get();
        }

        return view('portal.courses', array_merge($ctx, compact('enrolments', 'certificates')));
    }

    public function engagement(Request $request)
    {
        $this->context->ensureModuleEnabled('engagement');
        $ctx = $this->bootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];
        $academic = $selectedStudent ? $this->context->classAndSectionFor($selectedStudent) : ['class_id' => null];

        $ptmMeetings = collect();
        $ptmAttendances = collect();
        $surveys = collect();
        $answeredSurveyIds = [];
        $behaviors = collect();
        $hpcCards = collect();
        $documents = collect();
        $issuedCertificates = collect();
        $certificateRequests = collect();
        $complaints = collect();
        $labIssues = collect();
        $inventoryIssues = collect();

        if ($selectedStudent) {
            $ptmMeetings = PtmMeeting::where('school_id', $ctx['schoolId'])
                ->when(!empty($academic['class_id']), fn ($q) => $q->where(fn ($sq) => $sq->where('class_id', $academic['class_id'])->orWhere('school_class_id', $academic['class_id'])->orWhereNull('class_id')))
                ->orderByDesc('meeting_date')
                ->take(10)
                ->get();

            $ptmAttendances = PtmAttendance::where('student_id', $selectedStudent->id)
                ->whereIn('ptm_meeting_id', $ptmMeetings->pluck('id')->all() ?: [0])
                ->get()
                ->keyBy('ptm_meeting_id');

            $surveys = Survey::with('questions')
                ->where('school_id', $ctx['schoolId'])
                ->where('status', 'published')
                ->orderByDesc('id')
                ->take(10)
                ->get();

            $answeredSurveyIds = SurveyResponse::where('student_id', $selectedStudent->id)
                ->pluck('survey_id')
                ->all();

            $behaviors = StudentBehavior::where('student_id', $selectedStudent->id)
                ->orderByDesc('id')
                ->take(15)
                ->get();

            $hpcCards = HpcCard::where('student_id', $selectedStudent->id)
                ->whereIn('status', ['published', 'Published', 'approved', 'Approved'])
                ->orderByDesc('id')
                ->get();

            $documents = StudentDocument::where('student_id', $selectedStudent->id)
                ->orderByDesc('id')
                ->get();

            $issuedCertificates = IssuedCertificate::where('school_id', $ctx['schoolId'])
                ->where('recipient_type', 'student')
                ->where('recipient_id', $selectedStudent->id)
                ->where('status', 'issued')
                ->orderByDesc('id')
                ->get();

            $certificateRequests = CertificateRequest::where('school_id', $ctx['schoolId'])
                ->where('student_id', $selectedStudent->id)
                ->orderByDesc('id')
                ->get();

            $phone = $selectedStudent->student_phone ?: ($selectedStudent->guardian?->father_phone ?? null);
            $complaints = Complaint::where('school_id', $ctx['schoolId'])
                ->where(function ($q) use ($selectedStudent, $phone) {
                    $q->where('description', 'like', '%' . $selectedStudent->admission_no . '%');
                    if ($phone) {
                        $q->orWhere('phone', $phone);
                    }
                })
                ->orderByDesc('id')
                ->take(15)
                ->get();

            $labIssues = LabIssue::where('student_id', $selectedStudent->id)->orderByDesc('id')->take(10)->get();
            $inventoryIssues = InventoryIssuedItem::where('student_id', $selectedStudent->id)->orderByDesc('id')->take(10)->get();
        }

        $albums = GalleryAlbum::with(['photos' => fn ($q) => $q->orderByDesc('id')->take(6)])
            ->where('school_id', $ctx['schoolId'])
            ->where('is_published', true)
            ->orderByDesc('id')
            ->take(6)
            ->get();

        return view('portal.engagement', array_merge($ctx, compact(
            'academic',
            'ptmMeetings',
            'ptmAttendances',
            'surveys',
            'answeredSurveyIds',
            'behaviors',
            'hpcCards',
            'documents',
            'issuedCertificates',
            'certificateRequests',
            'complaints',
            'labIssues',
            'inventoryIssues',
            'albums'
        )));
    }

    public function submitSurvey(Request $request, int $id)
    {
        $this->context->ensureModuleEnabled('engagement');
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'answers' => 'required|array',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        $survey = Survey::with('questions')
            ->where('school_id', $student->school_id ?? 1)
            ->where('status', 'published')
            ->findOrFail($id);

        $already = SurveyResponse::where('survey_id', $survey->id)
            ->where('student_id', $student->id)
            ->exists();
        if ($already && !$survey->allow_resubmit) {
            return back()->with('info', 'You have already submitted a response for this survey.');
        }

        $response = SurveyResponse::create([
            'survey_id' => $survey->id,
            'user_id' => $user->id,
            'student_id' => $student->id,
            'respondent_name' => $survey->is_anonymous ? 'Anonymous' : $user->name,
            'respondent_role' => $user->role_key,
            'submitted_at' => now(),
        ]);

        foreach ($survey->questions as $q) {
            $val = $validated['answers'][$q->id] ?? null;
            if ($val === null || $val === '') {
                continue;
            }
            SurveyAnswer::create([
                'response_id' => $response->id,
                'question_id' => $q->id,
                'answer_text' => is_array($val) ? implode(', ', $val) : (string) $val,
                'numeric_value' => is_numeric($val) ? (float) $val : null,
                'choice_values' => is_array($val) ? $val : null,
            ]);
        }

        $survey->increment('responses_count');

        return redirect()->route('portal.engagement', ['student_id' => $student->id])
            ->with('success', 'Thank you! Your survey feedback has been recorded.');
    }

    public function storeComplaint(Request $request)
    {
        $this->context->ensureModuleEnabled('engagement');
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'complaint_type' => 'required|string|in:Academic,Transport,Infrastructure,Fees,Canteen,Other',
            'description' => 'required|string|min:5|max:1000',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        $phone = $student->student_phone ?: ($student->guardian?->father_phone ?? null);

        Complaint::create([
            'school_id' => $student->school_id ?? ($user->school_id ?? 1),
            'complaint_by' => $user->isParent() ? 'Parent' : 'Student',
            'complaint_type' => $validated['complaint_type'],
            'phone' => $phone,
            'date' => now()->toDateString(),
            'description' => "[{$student->admission_no} - {$student->full_name}] " . trim($validated['description']),
            'status' => 'Pending',
        ]);

        return redirect()->route('portal.engagement', ['student_id' => $student->id])
            ->with('success', 'Your helpdesk request has been submitted.');
    }

    public function downloadDocument(Request $request, int $id)
    {
        $this->context->ensureModuleEnabled('engagement');
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $doc = StudentDocument::findOrFail($id);
        $this->context->resolveStudentForUser($request, (int) $doc->student_id);

        $downloadName = $doc->name ?: basename((string) $doc->file_path);

        if ($doc->file_path && Storage::disk('local')->exists($doc->file_path)) {
            return Storage::disk('local')->download($doc->file_path, $downloadName);
        }

        if ($doc->file_path && Storage::disk('public')->exists($doc->file_path)) {
            return Storage::disk('public')->download($doc->file_path, $downloadName);
        }

        if ($doc->file_path && file_exists(public_path($doc->file_path))) {
            return response()->download(public_path($doc->file_path), $downloadName);
        }

        return back()->with('error', 'Document file is not available on disk.');
    }

    public function printCertificate(Request $request, int $id)
    {
        $this->context->ensureModuleEnabled('engagement');
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $issued = IssuedCertificate::where('recipient_type', 'student')
            ->where('status', 'issued')
            ->findOrFail($id);

        $student = $this->context->resolveStudentForUser($request, (int) $issued->recipient_id);
        if ((int) $issued->school_id !== (int) ($student->school_id ?? $issued->school_id)) {
            abort(403, 'This certificate belongs to another school.');
        }

        $school = School::find($issued->school_id);
        $cards = [ModulesController::snapshotForPrint($issued, $school)];

        return view('modules.certificates_print', [
            'school' => $school,
            'cards' => $cards,
            'isPreview' => false,
            'pageSize' => $cards[0]['page_size'] ?? 'A4',
            'layout' => $cards[0]['layout'] ?? 'Portrait',
            'backUrl' => route('portal.engagement', ['student_id' => $student->id]),
        ]);
    }

    public function storeCertificateRequest(Request $request)
    {
        $this->context->ensureModuleEnabled('engagement');
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'certificate_type' => 'required|string|in:Bonafide Certificate,Character Certificate,Study Certificate,Transfer Certificate (TC)',
            'purpose' => 'required|string|min:5|max:500',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        $schoolId = $student->school_id ?? ($user->school_id ?? 1);

        $duplicate = CertificateRequest::where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->where('certificate_type', $validated['certificate_type'])
            ->where('status', 'pending')
            ->exists();

        if ($duplicate) {
            return back()->with('info', 'A pending request for this certificate type is already under review.');
        }

        CertificateRequest::create([
            'school_id' => $schoolId,
            'student_id' => $student->id,
            'requested_by_user_id' => $user->id,
            'certificate_type' => $validated['certificate_type'],
            'purpose' => trim($validated['purpose']),
            'status' => 'pending',
        ]);

        return redirect()->route('portal.engagement', ['student_id' => $student->id])
            ->with('success', 'Your certificate request has been submitted to the school office.');
    }
}
