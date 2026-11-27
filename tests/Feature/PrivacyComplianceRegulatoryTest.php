<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\FeePayment;
use App\Models\Guardian;
use App\Models\PrivacyConsent;
use App\Models\PrivacyGrievance;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\Privacy\DataSubjectRightsService;
use App\Services\Privacy\PrivacyConsentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Validates Security, Privacy & Regulatory Compliance under DPDP Act 2023 & GDPR:
 * 1. Parental Consent Management for Minors (DPDP Sec. 9 & GDPR Art. 8)
 * 2. Field-Level Encryption at Rest for Sensitive PII (DPDP Sec. 8(5) & GDPR Art. 32)
 * 3. Machine-Readable Subject Access Request (SAR) Portability Export (DPDP Sec. 11 & GDPR Art. 15/20)
 * 4. Right to Erasure / "Right to be Forgotten" via Statutory Anonymization (DPDP Sec. 12(3) & GDPR Art. 17)
 * 5. Data Protection Officer (DPO) Grievance Redressal Mechanism (DPDP Sec. 13 & GDPR Art. 38)
 */
class PrivacyComplianceRegulatoryTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    private Student $student;
    private SchoolClass $class;
    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
        $this->student = $this->makeStudent();
        [$this->class, $this->section] = $this->makeClassWithSection('Class 6', 'A');
    }

    // ------------------------------------------------------------- 1. Parental Consent Workflows

    public function test_admission_initializes_statutory_and_optional_parental_consents()
    {
        $consentService = app(PrivacyConsentService::class);
        $consentService->initializeDefaultConsents(
            student: $this->student,
            preferences: [
                PrivacyConsent::PURPOSE_TRANSPORT => 'granted',
                PrivacyConsent::PURPOSE_MEDIA => 'declined',
            ],
            guardianId: $this->student->guardian?->id
        );

        // Mandatory consents are granted
        $this->assertDatabaseHas('privacy_consents', [
            'student_id' => $this->student->id,
            'purpose_code' => PrivacyConsent::PURPOSE_ACADEMIC,
            'is_mandatory' => true,
            'status' => 'granted',
        ]);

        $this->assertDatabaseHas('privacy_consents', [
            'student_id' => $this->student->id,
            'purpose_code' => PrivacyConsent::PURPOSE_EMERGENCY,
            'is_mandatory' => true,
            'status' => 'granted',
        ]);

        // Optional preferences are accurately reflected
        $this->assertDatabaseHas('privacy_consents', [
            'student_id' => $this->student->id,
            'purpose_code' => PrivacyConsent::PURPOSE_TRANSPORT,
            'is_mandatory' => false,
            'status' => 'granted',
        ]);

        $this->assertDatabaseHas('privacy_consents', [
            'student_id' => $this->student->id,
            'purpose_code' => PrivacyConsent::PURPOSE_MEDIA,
            'is_mandatory' => false,
            'status' => 'declined',
        ]);
    }

    public function test_mandatory_statutory_consent_cannot_be_withdrawn_while_student_active()
    {
        $consentService = app(PrivacyConsentService::class);
        $consentService->initializeDefaultConsents($this->student);

        $this->expectException(ValidationException::class);

        $consentService->updateConsent(
            student: $this->student,
            purposeCode: PrivacyConsent::PURPOSE_ACADEMIC,
            newStatus: 'withdrawn'
        );
    }

    public function test_optional_parental_consent_can_be_withdrawn_and_granted()
    {
        $consentService = app(PrivacyConsentService::class);
        $consentService->initializeDefaultConsents($this->student);

        // Withdraw transport consent
        $response = $this->post(route('compliance.privacy.consents.update', $this->student->id), [
            'purpose_code' => PrivacyConsent::PURPOSE_TRANSPORT,
            'status' => 'withdrawn',
            'reason' => 'Family relocated near school, bus no longer required.',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('privacy_consents', [
            'student_id' => $this->student->id,
            'purpose_code' => PrivacyConsent::PURPOSE_TRANSPORT,
            'status' => 'withdrawn',
        ]);

        // Grant media consent
        $this->post(route('compliance.privacy.consents.update', $this->student->id), [
            'purpose_code' => PrivacyConsent::PURPOSE_MEDIA,
            'status' => 'granted',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('privacy_consents', [
            'student_id' => $this->student->id,
            'purpose_code' => PrivacyConsent::PURPOSE_MEDIA,
            'status' => 'granted',
        ]);

        // Verify audit log captured the consent update
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => PrivacyConsent::class,
            'event' => 'updated',
        ]);
    }

    // ------------------------------------------------------------- 2. Field-Level Encryption at Rest

    public function test_sensitive_pii_field_level_encryption_at_rest()
    {
        $plainAadhaar = '998877665544';
        $plainBankAcct = 'SBI-9876543210';

        $student = Student::create([
            'school_id' => 1,
            'admission_no' => 'ENC-ADM-' . rand(1000, 9999),
            'first_name' => 'Crypt',
            'last_name' => 'Tester',
            'gender' => 'Male',
            'national_id_number' => $plainAadhaar,
            'bank_account_no' => $plainBankAcct,
        ]);

        // 1. Raw database value MUST be encrypted ciphertext (not matching plain text)
        $rawRow = DB::table('students')->where('id', $student->id)->first();
        $this->assertNotEquals($plainAadhaar, $rawRow->national_id_number);
        $this->assertNotEquals($plainBankAcct, $rawRow->bank_account_no);

        // 2. Ciphertext must decrypt correctly via Crypt
        $this->assertEquals($plainAadhaar, Crypt::decryptString($rawRow->national_id_number));
        $this->assertEquals($plainBankAcct, Crypt::decryptString($rawRow->bank_account_no));

        // 3. Eloquent model accessors decrypt transparently
        $fresh = Student::find($student->id);
        $this->assertEquals($plainAadhaar, $fresh->national_id_number);
        $this->assertEquals($plainBankAcct, $fresh->bank_account_no);

        // 4. Masked accessors protect data on UI presentation
        $this->assertEquals('•••• •••• 5544', $fresh->masked_national_id);
        $this->assertEquals('••••••••••3210', $fresh->masked_bank_account);
    }

    // ------------------------------------------------------------- 3. Subject Access Request (SAR) Portability

    public function test_subject_access_request_generates_json_portability_archive()
    {
        // Add sample data to student
        $this->student->update([
            'national_id_number' => '556677889900',
            'bank_account_no' => 'HDFC-11223344',
            'student_email' => 'student.sar@test.local',
        ]);

        app(PrivacyConsentService::class)->initializeDefaultConsents($this->student);

        $response = $this->get(route('compliance.privacy.export', $this->student->id));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json');
        $this->assertStringContainsString('student_data_portability_', $response->headers->get('Content-Disposition'));

        // Verify SAR export contents
        $data = app(DataSubjectRightsService::class)->exportStudentData($this->student);
        $this->assertEquals('DPDP Act 2023 (Section 11) & GDPR (Article 15 & 20)', $data['compliance_header']['legal_framework']);
        $this->assertEquals($this->student->admission_no, $data['personal_profile']['admission_no']);
        $this->assertEquals('•••• •••• 9900', $data['personal_profile']['masked_national_id']);
        $this->assertNotEmpty($data['privacy_consents_log']);

        // Verify audit log captured the SAR generation
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Student::class,
            'auditable_id' => $this->student->id,
            'event' => 'data_subject_export',
        ]);
    }

    // ------------------------------------------------------------- 4. Right to Erasure / Anonymization

    public function test_right_to_erasure_anonymizes_pii_while_preserving_statutory_financial_ledger()
    {
        // Setup student with linked user and a fee payment
        $this->student->update([
            'student_email' => 'to_erase@test.local',
            'national_id_number' => '112233445566',
            'bank_account_no' => 'AXIS-55667788',
        ]);

        $user = User::create([
            'name' => $this->student->full_name,
            'email' => 'to_erase@test.local',
            'password' => bcrypt('Secret123!'),
            'role' => 'STUDENT',
        ]);

        // Statutory fee receipt
        $payment = FeePayment::create([
            'school_id' => 1,
            'student_id' => $this->student->id,
            'invoice_no' => 'INV-STATUTORY-001',
            'amount_paid' => 15000,
            'payment_date' => now(),
            'payment_mode' => 'Cash',
        ]);

        // Execute Right to Erasure
        $response = $this->post(route('compliance.privacy.anonymize', $this->student->id), [
            'reason' => 'Formal withdrawal and data erasure request under DPDP Section 12(3)',
            'confirmation' => 'ERASE',
        ]);

        $response->assertRedirect(route('students.index'));
        $response->assertSessionHas('success');

        $this->student->refresh();
        $this->assertEquals('ANONYMIZED', $this->student->first_name);
        $this->assertEquals('STUDENT-' . $this->student->id, $this->student->last_name);
        $this->assertEquals('1970-01-01', $this->student->dob->toDateString());
        $this->assertNull($this->student->national_id_number);
        $this->assertNull($this->student->bank_account_no);
        $this->assertEquals('anonymized', $this->student->status);
        $this->assertNotNull($this->student->anonymized_at);

        // Guardian contacts sanitized
        $this->student->guardian->refresh();
        $this->assertNull($this->student->guardian->father_phone);
        $this->assertNull($this->student->guardian->mother_phone);
        $this->assertEquals('Redacted for Privacy (DPDP/GDPR)', $this->student->guardian->address);

        // Associated user deactivated
        $user->refresh();
        $this->assertNull($user->email_verified_at);
        $this->assertStringContainsString('@privacy.invalid', $user->email);

        // Statutory financial receipt is PRESERVED for 7-year audit retention
        $payment->refresh();
        $this->assertEquals(15000, (float) $payment->amount_paid);
        $this->assertEquals($this->student->id, $payment->student_id);

        // Verify security audit trail
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Student::class,
            'auditable_id' => $this->student->id,
            'event' => 'data_subject_erasure',
        ]);
    }

    // ------------------------------------------------------------- 5. DPO Grievances & Inquiries

    public function test_dpo_grievance_submission_and_resolution()
    {
        // 1. Submit a grievance / privacy inquiry
        $submitResponse = $this->post(route('compliance.privacy.grievances.submit'), [
            'requester_name' => 'Ramesh Sharma',
            'requester_email' => 'ramesh.parent@example.com',
            'requester_phone' => '9876543210',
            'student_id' => $this->student->id,
            'request_type' => 'consent_withdrawal',
            'details' => 'Requesting withdrawal of my son\'s photography consent across school social media channels.',
        ]);

        $submitResponse->assertSessionHas('success');

        $grievance = PrivacyGrievance::first();
        $this->assertNotNull($grievance);
        $this->assertStringStartsWith('DPO-', $grievance->ticket_no);
        $this->assertEquals('pending', $grievance->status);
        $this->assertGreaterThanOrEqual(29, (int) round(now()->diffInDays($grievance->statutory_deadline)));
        $this->assertLessThanOrEqual(30, (int) round(now()->diffInDays($grievance->statutory_deadline)));

        // 2. DPO resolves the ticket
        $resolveResponse = $this->post(route('compliance.privacy.grievances.resolve', $grievance->id), [
            'status' => 'resolved',
            'dpo_response' => 'Photography consent updated to withdrawn. Image removed from digital portal gallery.',
        ]);

        $resolveResponse->assertSessionHas('success');

        $grievance->refresh();
        $this->assertEquals('resolved', $grievance->status);
        $this->assertNotNull($grievance->resolved_at);
        $this->assertStringContainsString('Photography consent updated', $grievance->dpo_response);

        // 3. Verify audit log entry
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => PrivacyGrievance::class,
            'auditable_id' => $grievance->id,
            'event' => 'updated',
        ]);
    }
}
