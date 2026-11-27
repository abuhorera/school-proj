<?php

namespace App\Services\Privacy;

use App\Models\AuditLog;
use App\Models\PrivacyConsent;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Manages verifiable parental consent workflows under DPDP Act 2023 (Section 9) & GDPR (Article 8).
 */
class PrivacyConsentService
{
    public const PURPOSES = [
        PrivacyConsent::PURPOSE_ACADEMIC => [
            'title' => 'Academic Progression & Statutory Education',
            'description' => 'Mandatory for core school administration, attendance tracking, grading, report cards, and CBSE/State Board registration.',
            'mandatory' => true,
            'default' => PrivacyConsent::STATUS_GRANTED,
        ],
        PrivacyConsent::PURPOSE_EMERGENCY => [
            'title' => 'Emergency Health & Medical Safety',
            'description' => 'Mandatory for administering emergency first aid, allergy alerts, medical care, and school infirmary logging.',
            'mandatory' => true,
            'default' => PrivacyConsent::STATUS_GRANTED,
        ],
        PrivacyConsent::PURPOSE_TRANSPORT => [
            'title' => 'Real-Time Transport & Bus Tracking',
            'description' => 'Optional processing of GPS telemetry, boarding RFID scans, and automated SMS/push alerts for child commute safety.',
            'mandatory' => false,
            'default' => PrivacyConsent::STATUS_GRANTED,
        ],
        PrivacyConsent::PURPOSE_MEDIA => [
            'title' => 'Photography, Media & Publication',
            'description' => 'Optional publishing of student photographs or academic achievements in the school magazine, newsletter, or verified social media.',
            'mandatory' => false,
            'default' => PrivacyConsent::STATUS_DECLINED,
        ],
        PrivacyConsent::PURPOSE_BIOMETRIC => [
            'title' => 'Biometric & Facial Gate Identification',
            'description' => 'Optional processing of biometric templates for automated turnstile entry and digital cafeteria checkout.',
            'mandatory' => false,
            'default' => PrivacyConsent::STATUS_DECLINED,
        ],
        PrivacyConsent::PURPOSE_EDTECH => [
            'title' => 'Third-Party EdTech & Olympiad Platforms',
            'description' => 'Optional sharing of student name and class with external learning software, digital libraries, and scholarship competitions.',
            'mandatory' => false,
            'default' => PrivacyConsent::STATUS_DECLINED,
        ],
    ];

    /**
     * Initializes the default regulatory consent matrix upon student admission.
     */
    public function initializeDefaultConsents(
        Student $student,
        array $preferences = [],
        ?int $guardianId = null,
        string $verificationMethod = 'admission_form_verified',
        ?string $ipAddress = null
    ): void {
        $ip = $ipAddress ?: request()->ip();

        foreach (self::PURPOSES as $code => $meta) {
            $status = $meta['mandatory']
                ? PrivacyConsent::STATUS_GRANTED
                : ($preferences[$code] ?? $meta['default']);

            PrivacyConsent::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'purpose_code' => $code,
                ],
                [
                    'school_id' => $student->school_id ?? 1,
                    'guardian_id' => $guardianId ?? $student->guardian?->id,
                    'purpose_title' => $meta['title'],
                    'purpose_description' => $meta['description'],
                    'is_mandatory' => $meta['mandatory'],
                    'status' => $status,
                    'consent_version' => '1.0',
                    'consented_at' => $status === PrivacyConsent::STATUS_GRANTED ? now() : null,
                    'withdrawn_at' => $status === PrivacyConsent::STATUS_WITHDRAWN ? now() : null,
                    'ip_address' => $ip,
                    'verification_method' => $verificationMethod,
                    'notes' => $meta['mandatory'] ? 'Statutory educational processing basis.' : null,
                ]
            );
        }
    }

    /**
     * Updates or toggles an individual processing consent.
     */
    public function updateConsent(
        Student $student,
        string $purposeCode,
        string $newStatus,
        ?int $guardianId = null,
        ?string $reason = null,
        string $verificationMethod = 'parent_portal_optin',
        ?string $ipAddress = null
    ): PrivacyConsent {
        if (!array_key_exists($purposeCode, self::PURPOSES)) {
            throw ValidationException::withMessages(['purpose' => "Unknown processing purpose: {$purposeCode}."]);
        }

        $meta = self::PURPOSES[$purposeCode];

        if ($meta['mandatory'] && in_array($newStatus, [PrivacyConsent::STATUS_WITHDRAWN, PrivacyConsent::STATUS_DECLINED], true)) {
            throw ValidationException::withMessages([
                'purpose' => "Mandatory processing for '{$meta['title']}' cannot be withdrawn while the student is actively enrolled. Statutory education and health obligations apply.",
            ]);
        }

        $consent = PrivacyConsent::firstOrNew([
            'student_id' => $student->id,
            'purpose_code' => $purposeCode,
        ]);

        $oldStatus = $consent->status;
        $consent->fill([
            'school_id' => $student->school_id ?? 1,
            'guardian_id' => $guardianId ?? $student->guardian?->id,
            'purpose_title' => $meta['title'],
            'purpose_description' => $meta['description'],
            'is_mandatory' => $meta['mandatory'],
            'status' => $newStatus,
            'verification_method' => $verificationMethod,
            'ip_address' => $ipAddress ?: request()->ip(),
            'notes' => $reason ?: $consent->notes,
        ]);

        if ($newStatus === PrivacyConsent::STATUS_GRANTED && $oldStatus !== PrivacyConsent::STATUS_GRANTED) {
            $consent->consented_at = now();
            $consent->withdrawn_at = null;
        } elseif ($newStatus === PrivacyConsent::STATUS_WITHDRAWN && $oldStatus !== PrivacyConsent::STATUS_WITHDRAWN) {
            $consent->withdrawn_at = now();
        }

        $consent->save();

        // Audit privacy consent status change
        $user = Auth::user();
        AuditLog::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'Parent / Guardian',
            'event' => 'updated',
            'auditable_type' => PrivacyConsent::class,
            'auditable_id' => $consent->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $newStatus, 'reason' => $reason],
            'url' => request()->method() . ' ' . request()->path(),
            'ip_address' => request()->ip(),
        ]);

        return $consent;
    }

    /**
     * Get the full consent catalog with current student state.
     */
    public function getStudentConsents(Student $student)
    {
        return $student->privacyConsents()->get()->keyBy('purpose_code');
    }
}
