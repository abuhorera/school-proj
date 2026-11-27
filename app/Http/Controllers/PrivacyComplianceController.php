<?php

namespace App\Http\Controllers;

use App\Models\PrivacyConsent;
use App\Models\PrivacyGrievance;
use App\Models\School;
use App\Models\Student;
use App\Services\Privacy\DataSubjectRightsService;
use App\Services\Privacy\PrivacyConsentService;
use App\Services\Privacy\PrivacyGrievanceService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller handling Security, Privacy & Regulatory Compliance (DPDP Act 2023 & GDPR).
 */
class PrivacyComplianceController extends Controller
{
    /**
     * Privacy Notice & Purpose Specification Hub.
     */
    public function notice()
    {
        $school = School::first();
        $purposes = PrivacyConsentService::PURPOSES;

        return view('privacy.notice', compact('school', 'purposes'));
    }

    /**
     * Manage student parental consents.
     */
    public function consents($studentId, PrivacyConsentService $consentService)
    {
        $student = Student::with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian'])->findOrFail($studentId);
        $consents = $student->privacyConsents()->get()->keyBy('purpose_code');
        $catalog = PrivacyConsentService::PURPOSES;

        return view('privacy.consents', compact('student', 'consents', 'catalog'));
    }

    /**
     * Update or toggle an individual parental consent.
     */
    public function updateConsent($studentId, Request $request, PrivacyConsentService $consentService)
    {
        $student = Student::findOrFail($studentId);

        $data = $request->validate([
            'purpose_code' => 'required|string',
            'status' => 'required|in:granted,withdrawn,declined',
            'reason' => 'nullable|string|max:500',
        ]);

        $consentService->updateConsent(
            student: $student,
            purposeCode: $data['purpose_code'],
            newStatus: $data['status'],
            guardianId: $student->guardian?->id,
            reason: $data['reason'] ?? null,
            verificationMethod: $request->user() ? 'authenticated_user_action' : 'parent_portal_optin'
        );

        return back()->with('success', "Consent preference for {$data['purpose_code']} has been updated to {$data['status']}.");
    }

    /**
     * Subject Access Request (SAR) & Data Portability JSON Export.
     */
    public function export($studentId, DataSubjectRightsService $rightsService)
    {
        $student = Student::findOrFail($studentId);
        $data = $rightsService->exportStudentData($student);

        $filename = sprintf('student_data_portability_%s_%s.json', $student->admission_no, now()->format('Ymd_His'));

        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json',
            'X-Compliance-Framework' => 'DPDP-Act-2023-Sec-11',
        ]);
    }

    /**
     * Right to Erasure / "Right to be Forgotten" via Statutory Anonymization.
     */
    public function anonymize($studentId, Request $request, DataSubjectRightsService $rightsService)
    {
        $student = Student::findOrFail($studentId);

        $request->validate([
            'reason' => 'required|string|min:5|max:1000',
            'confirmation' => 'required|in:ERASE',
        ], [
            'confirmation.in' => 'Type ERASE into the confirmation box to authorize student record anonymization.',
        ]);

        $result = $rightsService->anonymizeStudent($student, $request->reason, $request->user()?->id);

        return redirect()->route('students.index')
            ->with('success', "Student {$result['pseudonym']} has been successfully anonymized in compliance with DPDP Act & GDPR.");
    }

    /**
     * DPO Grievances & Privacy Inquiries Dashboard.
     */
    public function grievances(Request $request)
    {
        $query = PrivacyGrievance::with('student')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('type')) {
            $query->where('request_type', $request->type);
        }

        $grievances = $query->paginate(20);
        $pendingCount = PrivacyGrievance::where('status', PrivacyGrievance::STATUS_PENDING)->count();
        $overdueCount = PrivacyGrievance::where('status', '!=', PrivacyGrievance::STATUS_RESOLVED)
            ->whereNotNull('statutory_deadline')
            ->where('statutory_deadline', '<', now())
            ->count();

        return view('privacy.grievances', compact('grievances', 'pendingCount', 'overdueCount'));
    }

    /**
     * Submit a privacy grievance or data inquiry ticket.
     */
    public function submitGrievance(Request $request, PrivacyGrievanceService $service)
    {
        $data = $request->validate([
            'requester_name' => 'required|string|max:150',
            'requester_email' => 'nullable|email|max:150',
            'requester_phone' => 'nullable|string|max:30',
            'student_id' => 'nullable|exists:students,id',
            'request_type' => 'required|in:data_access,consent_withdrawal,rectification,erasure,breach_report,general_inquiry',
            'details' => 'required|string|min:10|max:2000',
        ]);

        $grievance = $service->submitGrievance($data);

        return back()->with('success', "Your privacy inquiry has been registered under Ticket #{$grievance->ticket_no}. Our Data Protection Officer (DPO) will respond within 30 days.");
    }

    /**
     * Resolve a privacy grievance ticket.
     */
    public function resolveGrievance($id, Request $request, PrivacyGrievanceService $service)
    {
        $grievance = PrivacyGrievance::findOrFail($id);

        $request->validate([
            'dpo_response' => 'required|string|min:5|max:2000',
            'status' => 'required|in:resolved,rejected,in_review',
        ]);

        $service->resolveGrievance($grievance, $request->dpo_response, $request->user()?->id, $request->status);

        return back()->with('success', "Grievance Ticket #{$grievance->ticket_no} updated successfully.");
    }
}
