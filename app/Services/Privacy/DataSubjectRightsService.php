<?php

namespace App\Services\Privacy;

use App\Models\AuditLog;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

/**
 * Executes Data Subject Rights under DPDP Act 2023 & GDPR:
 * - Section 11 / Article 15 & 20: Right to Access & Machine-Readable Data Portability.
 * - Section 12(3) / Article 17: Right to Erasure / "Right to be Forgotten" via Statutory Anonymization.
 */
class DataSubjectRightsService
{
    /**
     * Generates a complete, structured JSON export of all personal data held for a student.
     */
    public function exportStudentData(Student $student): array
    {
        $school = School::find($student->school_id) ?? School::first();

        // 1. Profile & Identifiers
        $profile = [
            'student_id' => $student->id,
            'admission_no' => $student->admission_no,
            'full_name' => $student->full_name,
            'first_name' => $student->first_name,
            'middle_name' => $student->middle_name,
            'last_name' => $student->last_name,
            'gender' => $student->gender,
            'dob' => $student->dob?->toDateString(),
            'blood_group' => $student->blood_group,
            'student_email' => $student->student_email,
            'status' => $student->status,
            'admission_date' => $student->admission_date?->toDateString(),
            'masked_national_id' => $student->masked_national_id,
            'masked_bank_account' => $student->masked_bank_account,
            'bank_name' => $student->bank_name,
            'ifsc_code' => $student->ifsc_code,
            'category' => $student->category?->name,
            'house' => $student->house?->name,
        ];

        // 2. Guardian & Contact Particulars
        $guardian = $student->guardian ? [
            'father_name' => $student->guardian->father_name,
            'father_phone_masked' => $student->guardian->father_phone ? substr($student->guardian->father_phone, 0, 2) . '******' . substr($student->guardian->father_phone, -2) : null,
            'father_occupation' => $student->guardian->father_occupation,
            'mother_name' => $student->guardian->mother_name,
            'mother_phone_masked' => $student->guardian->mother_phone ? substr($student->guardian->mother_phone, 0, 2) . '******' . substr($student->guardian->mother_phone, -2) : null,
            'mother_occupation' => $student->guardian->mother_occupation,
            'emergency_contact' => $student->guardian->emergency_contact,
            'address' => $student->guardian->address,
        ] : null;

        // 3. Academic Enrollments
        $enrollments = $student->enrollments()->with(['academicSession', 'schoolClass', 'section'])->get()->map(fn ($e) => [
            'session' => $e->academicSession?->name,
            'class' => $e->schoolClass?->name,
            'section' => $e->section?->name,
            'roll_no' => $student->roll_no,
            'enrolled_at' => $e->enrolled_at?->toDateString(),
        ]);

        // 4. Verification Documents (Metadata only, internal server storage paths redacted)
        $documents = $student->documents()->get()->map(fn ($d) => [
            'title' => $d->title,
            'file_name' => $d->file_name,
            'category' => $d->category ?? 'General',
            'created_at' => $d->created_at?->toIso8601String(),
        ]);

        // 5. Financial Ledger & Receipt History
        $feePayments = $student->feePayments()->get()->map(fn ($p) => [
            'invoice_no' => $p->invoice_no,
            'amount_paid' => (float) $p->amount_paid,
            'payment_date' => $p->payment_date?->toDateString(),
            'payment_mode' => $p->payment_mode,
            'transaction_id' => $p->transaction_id,
        ]);

        // 6. Privacy & Parental Consent Audit Trail
        $consents = $student->privacyConsents()->get()->map(fn ($c) => [
            'purpose_code' => $c->purpose_code,
            'purpose_title' => $c->purpose_title,
            'is_mandatory' => $c->is_mandatory,
            'status' => $c->status,
            'consented_at' => $c->consented_at?->toIso8601String(),
            'withdrawn_at' => $c->withdrawn_at?->toIso8601String(),
            'verification_method' => $c->verification_method,
        ]);

        // Log the SAR generation in security audit log
        $user = Auth::user();
        AuditLog::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'Data Subject Export',
            'event' => 'data_subject_export',
            'auditable_type' => Student::class,
            'auditable_id' => $student->id,
            'old_values' => null,
            'new_values' => ['action' => 'Subject Access Request (SAR) Portability JSON Export'],
            'url' => request()->method() . ' ' . request()->path(),
            'ip_address' => request()->ip(),
        ]);

        return [
            'compliance_header' => [
                'legal_framework' => 'DPDP Act 2023 (Section 11) & GDPR (Article 15 & 20)',
                'data_fiduciary' => $school?->name ?? 'School ERP System',
                'exported_at' => now()->toIso8601String(),
                'export_type' => 'Machine-Readable Personal Data Portability Archive',
            ],
            'personal_profile' => $profile,
            'guardian_particulars' => $guardian,
            'academic_enrollment_history' => $enrollments,
            'statutory_verification_documents' => $documents,
            'financial_receipt_history' => $feePayments,
            'privacy_consents_log' => $consents,
        ];
    }

    /**
     * Executes the "Right to be Forgotten" via Statutory Anonymization & PII Sanitization.
     */
    public function anonymizeStudent(Student $student, string $reason, ?int $authorizedByUserId = null): array
    {
        if (empty(trim($reason))) {
            throw ValidationException::withMessages(['reason' => 'A formal regulatory justification is required to anonymize student records.']);
        }

        if ($student->isAnonymized()) {
            throw ValidationException::withMessages(['student' => 'This student record has already been sanitized and anonymized.']);
        }

        $userId = $authorizedByUserId ?: Auth::id();
        $studentId = $student->id;
        $origEmail = $student->student_email;

        // 1. Remove photo file if present on disk
        if ($student->photo && File::exists(public_path($student->photo))) {
            @File::delete(public_path($student->photo));
        }

        // 2. Anonymize Student Profile
        $columnsToAnonymize = [
            'first_name' => 'ANONYMIZED',
            'middle_name' => null,
            'last_name' => 'STUDENT-' . $studentId,
            'student_email' => 'erased-' . $studentId . '@privacy.invalid',
            'student_phone' => null,
            'national_id_number' => null,
            'dob' => '1970-01-01',
            'blood_group' => null,
            'religion' => null,
            'category_id' => null,
            'mother_tongue' => null,
            'place_of_birth' => null,
            'photo' => null,
            'bank_account_no' => null,
            'bank_name' => null,
            'ifsc_code' => null,
            'current_address' => null,
            'permanent_address' => null,
            'custom_fields' => null,
            'status' => 'anonymized',
            'anonymized_at' => now(),
            'anonymized_by' => $userId,
        ];
        $validColumns = \Illuminate\Support\Facades\Schema::getColumnListing('students');
        $student->forceFill(array_intersect_key($columnsToAnonymize, array_flip($validColumns)))->save();

        // 3. Anonymize Guardian Contact Particulars while preserving relational link for statutory tax invoices
        if ($student->guardian) {
            $student->guardian->update([
                'father_name' => 'Anonymized Guardian ' . $studentId,
                'father_phone' => null,
                'father_occupation' => null,
                'father_qualification' => null,
                'mother_name' => null,
                'mother_phone' => null,
                'mother_occupation' => null,
                'mother_qualification' => null,
                'parent_email' => null,
                'emergency_contact' => null,
                'address' => 'Redacted for Privacy (DPDP/GDPR)',
            ]);
        }

        // 4. Deactivate associated portal login account
        if ($origEmail) {
            $user = User::where('email', $origEmail)->first();
            if ($user) {
                $user->update([
                    'email' => 'deactivated-' . $user->id . '@privacy.invalid',
                    'email_verified_at' => null,
                    'password' => bcrypt(str()->random(32)),
                ]);
            }
        }

        // 5. Clean up personal uploaded documents
        foreach ($student->documents as $doc) {
            if ($doc->file_path && File::exists(storage_path('app/' . $doc->file_path))) {
                @File::delete(storage_path('app/' . $doc->file_path));
            }
            $doc->delete();
        }

        // 6. Security Audit Log
        AuditLog::create([
            'user_id' => $userId,
            'user_name' => Auth::user()?->name ?? 'System Administrator / DPO',
            'event' => 'data_subject_erasure',
            'auditable_type' => Student::class,
            'auditable_id' => $studentId,
            'old_values' => ['status' => 'active'],
            'new_values' => [
                'status' => 'anonymized',
                'reason' => $reason,
                'statutory_note' => 'PII redacted. Financial transaction records retained for statutory 7-year audit obligations under pseudonymized ID.',
            ],
            'url' => request()->method() . ' ' . request()->path(),
            'ip_address' => request()->ip(),
        ]);

        return [
            'status' => 'success',
            'student_id' => $studentId,
            'pseudonym' => 'ANONYMIZED STUDENT-' . $studentId,
            'anonymized_at' => now()->toIso8601String(),
            'message' => 'Personal identifiable information has been redacted and sanitized under DPDP Act / GDPR. Financial ledger preserved under pseudonym.',
        ];
    }
}
