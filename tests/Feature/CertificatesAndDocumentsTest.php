<?php

namespace Tests\Feature;

use App\Models\CertificateRequest;
use App\Models\CertificateTemplate;
use App\Models\ComplianceDocument;
use App\Models\Course;
use App\Models\CourseCertificate;
use App\Models\IssuedCertificate;
use App\Models\School;
use App\Models\Staff;
use App\Models\StudentDocument;
use App\Models\StudentExit;
use App\Models\User;
use App\Support\ModuleAccess;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

class CertificatesAndDocumentsTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        ModuleAccess::flush();
        Storage::fake('local');
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        ModuleAccess::flush();
        parent::tearDown();
    }

    private function createTemplate(School $school, array $overrides = []): CertificateTemplate
    {
        return CertificateTemplate::create(array_merge([
            'school_id' => $school->id,
            'name' => 'Bonafide Standard',
            'certificate_type' => 'Bonafide Certificate',
            'target_type' => 'student',
            'category' => 'bonafide',
            'layout' => 'Portrait',
            'page_size' => 'A4',
            'accent_color' => '#1e3a8a',
            'border_style' => 'classic',
            'header_text' => '{school_name}',
            'body_content' => '<p>Certify that <strong>{student_name}</strong> ({admission_no}) of {class_section}, Father: {father_name}, Roll: {roll_no}.</p>',
            'footer_text' => 'Verified.',
            'signatory_left_label' => 'Clerk',
            'signatory_right_label' => 'Principal',
            'is_default' => true,
            'is_active' => true,
        ], $overrides));
    }

    public function test_all_certificate_tabs_render_cleanly(): void
    {
        $this->makeSchool();
        $this->actingAsAdmin();

        foreach (['templates', 'generate', 'issued', 'requests'] as $tab) {
            $this->get('/school/modules/certificates?tab=' . $tab)->assertOk();
        }
    }

    public function test_rbac_blocks_finance_roles_and_gates_teachers(): void
    {
        $school = $this->makeSchool();
        $this->createTemplate($school);

        foreach (['ACCOUNTANT', 'CASHIER'] as $role) {
            $user = User::create([
                'school_id' => $school->id,
                'name' => $role,
                'email' => strtolower($role) . '@school.test',
                'password' => bcrypt('secret123'),
                'role' => $role,
            ]);
            $this->actingAs($user)->get('/school/modules/certificates')->assertStatus(403);
            $this->actingAs($user)->get('/school/student-exits')->assertStatus(403);
            $this->actingAs($user)->get('/school/compliance/documents')->assertStatus(403);
        }

        $teacher = User::create([
            'school_id' => $school->id,
            'name' => 'Teacher',
            'email' => 'teacher@school.test',
            'password' => bcrypt('secret123'),
            'role' => 'TEACHER',
        ]);
        // Without module grant, teacher is blocked.
        ModuleAccess::saveUserMatrix($teacher, Modules::expandGrants([]));
        $this->actingAs($teacher)->get('/school/modules/certificates')->assertStatus(403);

        // Once granted view access, teacher can open certificates screen.
        ModuleAccess::saveUserMatrix($teacher, Modules::expandGrants(['certificates' => ['view']]));
        $this->actingAs($teacher)->get('/school/modules/certificates')->assertOk();
    }

    public function test_template_crud_clone_default_and_last_template_guard(): void
    {
        $school = $this->makeSchool();
        $this->actingAsAdmin();

        $this->post(route('certificates.templates.store'), [
            'name' => 'Merit Gold',
            'certificate_type' => 'Merit Award Certificate',
            'target_type' => 'student',
            'category' => 'merit',
            'layout' => 'Landscape',
            'page_size' => 'A4',
            'accent_color' => '#b45309',
            'border_style' => 'ornate',
            'header_text' => '{school_name}',
            'body_content' => '<p>Presented to {student_name} for {event_name}.</p>',
            'footer_text' => 'Congrats',
            'is_default' => '1',
        ])->assertRedirect(route('modules.certificates', ['tab' => 'templates']));

        $tpl = CertificateTemplate::where('name', 'Merit Gold')->firstOrFail();
        $this->assertTrue($tpl->is_default);
        $this->assertEquals($school->id, $tpl->school_id);

        // Cannot delete the last student template.
        $this->delete(route('certificates.templates.delete', $tpl->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('certificate_templates', ['id' => $tpl->id]);

        // Clone creates a second template, allowing update and deletion.
        $this->post(route('certificates.templates.clone', $tpl->id))
            ->assertRedirect(route('modules.certificates', ['tab' => 'templates']));
        $copy = CertificateTemplate::where('name', 'Copy of Merit Gold')->firstOrFail();

        $this->put(route('certificates.templates.update', $copy->id), [
            'name' => 'Merit Silver',
            'certificate_type' => 'Merit Award Certificate',
            'target_type' => 'student',
            'category' => 'merit',
            'layout' => 'Portrait',
            'page_size' => 'A5',
            'accent_color' => '#334155',
            'border_style' => 'modern',
            'header_text' => '{school_name}',
            'body_content' => '<p>Updated body for {student_name}.</p>',
        ])->assertRedirect();
        $this->assertEquals('Merit Silver', $copy->fresh()->name);

        $this->get(route('certificates.templates.preview', $copy->id))->assertOk();
        $this->delete(route('certificates.templates.delete', $copy->id))->assertRedirect();
        $this->assertDatabaseMissing('certificate_templates', ['id' => $copy->id]);
    }

    public function test_certificate_generation_uses_real_data_invents_nothing_and_verifies(): void
    {
        $school = $this->makeSchool();
        $this->actingAsAdmin();
        [$class, $section] = $this->makeClassWithSection('Class 8', 'C');

        // Student with no roll number should NOT get a fake roll number or 'Class 10' or 'Parent'.
        $student = $this->makeStudent([
            'first_name' => 'Kabir',
            'last_name' => 'Verma',
            'admission_no' => 'ADM-808',
            'roll_no' => null,
        ], $class, $section);

        $tpl = $this->createTemplate($school);

        $html = $this->post(route('certificates.generate'), [
            'template_id' => $tpl->id,
            'recipient_type' => 'student',
            'recipient_ids' => [$student->id],
            'issue_date' => '2026-12-06',
        ])->assertOk()->content();

        $this->assertStringContainsString('Kabir Verma', $html);
        $this->assertStringContainsString('ADM-808', $html);
        $this->assertStringContainsString('Class 8 (C)', $html);
        $this->assertStringNotContainsString('Class 10', $html);

        $issued = IssuedCertificate::firstOrFail();
        $this->assertEquals('issued', $issued->status);
        $this->assertStringStartsWith('CERT-2026-', $issued->certificate_no);

        // Public verification page works for valid certificate.
        $this->get(route('certificates.verify', ['code' => $issued->verification_code]))
            ->assertOk()
            ->assertSee('VALID &amp; AUTHENTIC CERTIFICATE', false)
            ->assertSee('Kabir Verma');

        // Revoke certificate and verify watermark & verification status.
        $this->post(route('certificates.revoke', $issued->id), [
            'reason' => 'Name spelling correction required',
        ])->assertSessionHas('success');

        $this->assertEquals('revoked', $issued->fresh()->status);

        $this->get(route('certificates.print', $issued->id))
            ->assertOk()
            ->assertSee('REVOKED');

        $this->get(route('certificates.verify', ['code' => $issued->verification_code]))
            ->assertOk()
            ->assertSee('REVOKED CERTIFICATE');
    }

    public function test_multi_school_isolation_blocks_cross_school_templates_and_students(): void
    {
        $schoolA = $this->makeSchool();
        $schoolB = School::create(['name' => 'Other School', 'code' => 'OTH-99']);
        $tplA = $this->createTemplate($schoolA);
        $studentA = $this->makeStudent(['first_name' => 'Aarav', 'last_name' => 'Shah']);

        $adminB = User::create([
            'school_id' => $schoolB->id,
            'name' => 'Admin B',
            'email' => 'adminb@other.test',
            'password' => bcrypt('secret123'),
            'role' => 'SCHOOL_ADMIN',
        ]);

        // Admin B cannot generate using School A's template or School A's student.
        $this->actingAs($adminB)->post(route('certificates.generate'), [
            'template_id' => $tplA->id,
            'recipient_type' => 'student',
            'recipient_ids' => [$studentA->id],
        ])->assertSessionHasErrors(['template_id', 'recipient_ids.0']);

        $this->actingAs($adminB)->get(route('certificates.templates.preview', $tplA->id))
            ->assertStatus(404);
    }

    public function test_portal_document_download_from_local_disk_and_request_workflow(): void
    {
        $school = $this->makeSchool();
        [$class, $section] = $this->makeClassWithSection('Class 6', 'A');
        $portalUser = User::create([
            'school_id' => $school->id,
            'name' => 'Student User',
            'email' => 'student.doc@school.test',
            'password' => bcrypt('secret123'),
            'role' => 'STUDENT',
        ]);
        $student = $this->makeStudent([
            'first_name' => 'Riya',
            'last_name' => 'Sen',
            'user_id' => $portalUser->id,
            'student_email' => 'student.doc@school.test',
        ], $class, $section);

        // Store file on local disk just like StudentController does.
        Storage::disk('local')->put('student_documents/birth_cert.pdf', 'PDF-BYTES');
        $doc = StudentDocument::create([
            'student_id' => $student->id,
            'name' => 'Birth Certificate.pdf',
            'file_path' => 'student_documents/birth_cert.pdf',
            'file_size' => 9,
            'file_type' => 'application/pdf',
        ]);

        // Portal download now succeeds from local disk!
        $this->actingAs($portalUser)
            ->get(route('portal.documents.download', $doc->id))
            ->assertOk()
            ->assertDownload('Birth Certificate.pdf');

        // Student submits certificate request from portal.
        $this->actingAs($portalUser)
            ->post(route('portal.certificate-requests.store'), [
                'student_id' => $student->id,
                'certificate_type' => 'Bonafide Certificate',
                'purpose' => 'Passport application verification',
            ])->assertRedirect();

        $req = CertificateRequest::firstOrFail();
        $this->assertEquals('pending', $req->status);

        // Admin approves and issues it.
        $tpl = $this->createTemplate($school);
        $this->actingAsAdmin();
        $this->post(route('certificates.requests.handle', $req->id), [
            'action' => 'issue',
            'template_id' => $tpl->id,
            'admin_remarks' => 'Verified for passport',
        ])->assertSessionHas('success');

        $req->refresh();
        $this->assertEquals('issued', $req->status);
        $this->assertNotNull($req->issued_certificate_id);

        // Student can view/print their issued certificate from portal.
        $this->actingAs($portalUser)
            ->get(route('portal.certificates.print', $req->issued_certificate_id))
            ->assertOk()
            ->assertSee('Riya Sen');
    }

    public function test_compliance_vault_upload_download_and_delete_cleanup(): void
    {
        $school = $this->makeSchool();
        $this->actingAsAdmin();

        $file = UploadedFile::fake()->create('fire_noc.pdf', 120, 'application/pdf');

        $this->post(route('compliance.documents.store'), [
            'owner_type' => 'school',
            'category' => 'Fire Safety NOC',
            'title' => 'Fire Safety NOC 2026',
            'document_number' => 'FS-2026-01',
            'document_file' => $file,
        ])->assertRedirect();

        $doc = ComplianceDocument::firstOrFail();
        $this->assertNotNull($doc->file_path);
        $this->assertTrue(Storage::disk('local')->exists($doc->file_path));

        $this->get(route('compliance.documents.download', $doc->id))
            ->assertOk()
            ->assertDownload('fire_noc.pdf');

        $storedPath = $doc->file_path;
        $this->delete(route('compliance.documents.destroy', $doc->id))->assertRedirect();
        $this->assertFalse(Storage::disk('local')->exists($storedPath));
    }

    public function test_tc_exit_checks_pending_dues_and_generates_printable_tc(): void
    {
        $school = $this->makeSchool();
        $this->actingAsAdmin();
        $this->createTemplate($school, [
            'name' => 'TC Default',
            'certificate_type' => 'Transfer Certificate',
            'category' => 'tc',
        ]);

        $student = $this->makeStudent(['first_name' => 'Dev', 'last_name' => 'Patel']);
        [, $masters] = $this->makeFeeGroup(['Tuition' => 5000]);
        $this->allocate($student, $masters->first());

        // Blocked when unpaid fees exist and force_issue is not checked.
        $this->post(route('students.exits.store'), [
            'student_id' => $student->id,
            'reason' => 'Parent Relocation',
            'exit_date' => '2026-12-06',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('student_exits', 0);

        // Force issue succeeds, creates exit + issued TC certificate, and prints cleanly.
        $this->post(route('students.exits.store'), [
            'student_id' => $student->id,
            'reason' => 'Parent Relocation',
            'exit_date' => '2026-12-06',
            'conduct' => 'Exemplary',
            'force_issue' => '1',
        ])->assertRedirect(route('students.exits'));

        $exit = StudentExit::firstOrFail();
        $this->assertEquals('withdrawn', $student->fresh()->status);

        // Duplicate TC is blocked.
        $this->post(route('students.exits.store'), [
            'student_id' => $student->id,
            'reason' => 'Parent Relocation',
            'exit_date' => '2026-12-06',
            'force_issue' => '1',
        ])->assertSessionHas('error');

        $this->get(route('students.exits.print', $exit->id))->assertRedirect();
        $issuedTc = IssuedCertificate::where('certificate_no', $exit->tc_number)->firstOrFail();
        $this->get(route('certificates.print', $issuedTc->id))
            ->assertOk()
            ->assertSee('Dev Patel')
            ->assertSee($exit->tc_number);
    }

    public function test_course_certificate_print_uses_school_name_and_search_works(): void
    {
        $school = $this->makeSchool();
        $this->actingAsAdmin();

        $course = Course::create(['title' => 'Python Bootcamp', 'status' => 'published']);
        $c1 = CourseCertificate::create([
            'course_id' => $course->id,
            'user_type' => 'student',
            'user_id' => 1,
            'learner_name' => 'Ananya Gupta',
            'certificate_no' => 'CRS-001',
            'kind' => 'completion',
            'status' => 'issued',
            'issued_at' => now(),
        ]);
        CourseCertificate::create([
            'course_id' => $course->id,
            'user_type' => 'student',
            'user_id' => 2,
            'learner_name' => 'Rohit Sharma',
            'certificate_no' => 'CRS-002',
            'kind' => 'completion',
            'status' => 'issued',
            'issued_at' => now(),
        ]);

        $this->get('/school/courses/certificates?q=Ananya')
            ->assertOk()
            ->assertSee('Ananya Gupta')
            ->assertDontSee('Rohit Sharma');

        $this->get(route('courses.certificates.print', $c1->id))
            ->assertOk()
            ->assertSee($school->name)
            ->assertDontSee('Mount Carmel High School')
            ->assertDontSee('Dr. Alok Nath');
    }

    public function test_student_document_upload_rejects_unsafe_extensions_and_isolates_schools(): void
    {
        $schoolA = $this->makeSchool();
        $schoolB = School::create(['name' => 'School B', 'code' => 'SCH-B']);
        [$class, $section] = $this->makeClassWithSection('Class 4', 'A');
        $studentA = $this->makeStudent(['first_name' => 'Sara', 'last_name' => 'Khan'], $class, $section);

        $this->actingAsAdmin();
        $unsafeFile = UploadedFile::fake()->create('evil.html', 10, 'text/html');
        $this->post(route('students.store'), [
            'admission_no' => 'ADM-SAFE-1',
            'roll_no' => '99',
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'first_name' => 'Zoya',
            'gender' => 'Female',
            'date_of_birth' => '2015-05-05',
            'father_name' => 'Imran',
            'father_phone' => '9876500001',
            'documents' => [
                ['name' => 'Malicious', 'file' => $unsafeFile],
            ],
        ])->assertSessionHasErrors(['documents.0.file']);

        Storage::disk('local')->put('student_documents/sara_doc.pdf', 'PDF');
        $docA = StudentDocument::create([
            'student_id' => $studentA->id,
            'name' => 'Sara Doc.pdf',
            'file_path' => 'student_documents/sara_doc.pdf',
            'file_size' => 3,
            'file_type' => 'application/pdf',
        ]);

        $adminB = User::create([
            'school_id' => $schoolB->id,
            'name' => 'Admin B',
            'email' => 'adminb.doc@school.test',
            'password' => bcrypt('secret123'),
            'role' => 'SCHOOL_ADMIN',
        ]);

        $this->actingAs($adminB)
            ->get(route('students.download-document', $docA->id))
            ->assertStatus(403);
    }

    public function test_indian_school_tc_layout_renders_authentic_cbse_fields_from_db(): void
    {
        $school = $this->makeSchool();
        $school->update([
            'code' => 'IND-042',
            'address' => 'Nagaon, Assam',
        ]);
        $this->actingAsAdmin();
        [$class, $section] = $this->makeClassWithSection('Class 10', 'A');

        $student = $this->makeStudent([
            'first_name' => 'Aryan',
            'last_name' => 'Bordoloi',
            'admission_no' => 'ADM-2026-07',
            'dob' => '2011-08-15',
            'admission_date' => '2019-04-05',
            'nationality' => 'Indian',
        ], $class, $section);

        $student->guardian->update([
            'father_name' => 'Prakash Bordoloi',
            'mother_name' => 'Meera Bordoloi',
        ]);

        $tcTpl = $this->createTemplate($school, [
            'name' => 'Indian CBSE TC',
            'certificate_type' => 'Transfer Certificate',
            'category' => 'tc',
            'accent_color' => '#14532d',
            'border_style' => 'indian_tc',
            'body_content' => \App\Support\CertificateRenderer::indianTcDefaultBody(),
        ]);

        $html = $this->post(route('certificates.generate'), [
            'template_id' => $tcTpl->id,
            'recipient_type' => 'student',
            'recipient_ids' => [$student->id],
            'book_no' => 'BK-12',
            'dob_proof' => 'Birth Certificate',
            'social_category' => 'General',
            'conduct' => 'Good',
            'leaving_reason' => 'Higher Studies',
        ])->assertOk()->content();

        $this->assertStringContainsString('itc-banner', $html);
        $this->assertStringContainsString('TRANSFER CERTIFICATE', $html);
        $this->assertStringContainsString('itc-serial-stamp', $html);
        $this->assertStringContainsString('itc-seal-svg', $html);
        $this->assertStringContainsString('IND-042', $html);
        $this->assertStringContainsString('BK-12', $html);
        $this->assertStringContainsString('ADM-2026-07', $html);
        $this->assertStringContainsString('Aryan Bordoloi', $html);
        $this->assertStringContainsString('Meera Bordoloi', $html);
        $this->assertStringContainsString('Prakash Bordoloi', $html);
        $this->assertStringContainsString('15 Aug 2011', $html);
        $this->assertStringContainsString('Fifteenth August Two Thousand Eleven', $html);
        $this->assertStringContainsString('Birth Certificate', $html);
        $this->assertStringContainsString('05 Apr 2019', $html);

        $classicTpl = $this->createTemplate($school, [
            'name' => 'Indian Classic White TC',
            'certificate_type' => 'Transfer Certificate',
            'category' => 'tc',
            'accent_color' => '#1e293b',
            'border_style' => 'indian_tc_classic',
            'body_content' => \App\Support\CertificateRenderer::indianTcDefaultBody(),
            'is_default' => false,
        ]);

        $classicHtml = $this->get(route('certificates.templates.preview', $classicTpl->id))
            ->assertOk()
            ->content();
        $this->assertStringContainsString('itc-classic-header', $classicHtml);
        $this->assertStringContainsString('itc-outer-frame', $classicHtml);
        $this->assertStringContainsString('TRANSFER CERTIFICATE', $classicHtml);
    }
}
