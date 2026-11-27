<?php

namespace App\Services\Privacy;

use App\Models\AuditLog;
use App\Models\PrivacyGrievance;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Handles Privacy Inquiries, Data Principal Complaints, and Grievance Redressal
 * under DPDP Act 2023 (Section 13) & GDPR (Article 38/39).
 */
class PrivacyGrievanceService
{
    /**
     * Files a new privacy grievance or Subject Access Request ticket.
     */
    public function submitGrievance(array $data): PrivacyGrievance
    {
        $year = date('Y');
        $random = strtoupper(Str::random(4));
        $count = PrivacyGrievance::whereYear('created_at', $year)->count() + 1;
        $ticketNo = sprintf('DPO-%s-%04d-%s', $year, $count, $random);

        $grievance = PrivacyGrievance::create([
            'school_id' => $data['school_id'] ?? 1,
            'ticket_no' => $ticketNo,
            'requester_type' => $data['requester_type'] ?? 'parent',
            'requester_name' => trim($data['requester_name']),
            'requester_email' => $data['requester_email'] ?? null,
            'requester_phone' => $data['requester_phone'] ?? null,
            'student_id' => $data['student_id'] ?? null,
            'request_type' => $data['request_type'] ?? 'general_inquiry',
            'details' => trim($data['details']),
            'status' => PrivacyGrievance::STATUS_PENDING,
            'statutory_deadline' => now()->addDays(30), // Statutory 30-day SLA under DPDP
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'user_name' => Auth::user()?->name ?? $grievance->requester_name,
            'event' => 'created',
            'auditable_type' => PrivacyGrievance::class,
            'auditable_id' => $grievance->id,
            'old_values' => null,
            'new_values' => ['ticket_no' => $ticketNo, 'type' => $grievance->request_type],
            'url' => request()->method() . ' ' . request()->path(),
            'ip_address' => request()->ip(),
        ]);

        return $grievance;
    }

    /**
     * Resolves or closes a grievance ticket with DPO findings.
     */
    public function resolveGrievance(
        PrivacyGrievance $grievance,
        string $responseNote,
        ?int $resolvedByUserId = null,
        string $status = PrivacyGrievance::STATUS_RESOLVED
    ): PrivacyGrievance {
        if (empty(trim($responseNote))) {
            throw ValidationException::withMessages(['dpo_response' => 'A formal DPO response resolution note is required.']);
        }

        $userId = $resolvedByUserId ?: Auth::id();
        $oldStatus = $grievance->status;

        $grievance->update([
            'status' => $status,
            'dpo_response' => trim($responseNote),
            'resolved_by' => $userId,
            'resolved_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $userId,
            'user_name' => Auth::user()?->name ?? 'DPO',
            'event' => 'updated',
            'auditable_type' => PrivacyGrievance::class,
            'auditable_id' => $grievance->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $status, 'dpo_response' => $responseNote],
            'url' => request()->method() . ' ' . request()->path(),
            'ip_address' => request()->ip(),
        ]);

        return $grievance;
    }
}
