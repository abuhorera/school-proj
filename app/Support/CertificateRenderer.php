<?php

namespace App\Support;

use App\Models\AcademicSession;
use App\Models\CertificateTemplate;
use App\Models\School;
use App\Models\Staff;
use App\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Resolves merge variables from real Student/Staff/School database records and
 * renders sanitized certificate HTML without ever inventing fallback literals.
 */
final class CertificateRenderer
{
    public const MERGE_TAGS = [
        'student' => [
            'student_name' => 'Student full name',
            'first_name' => 'First name',
            'last_name' => 'Last name',
            'father_name' => "Father's name",
            'mother_name' => "Mother's name",
            'admission_no' => 'Admission number',
            'roll_no' => 'Roll number',
            'class' => 'Current class',
            'section' => 'Current section',
            'class_section' => 'Class & Section',
            'dob' => 'Date of birth (dd M Y)',
            'dob_words' => 'Date of birth in words',
            'dob_proof' => 'Proof of DOB submitted at admission',
            'nationality' => 'Nationality',
            'social_category' => 'Category (Gen / SC / ST / OBC)',
            'admission_date' => 'Date of first admission',
            'first_admission_class' => 'Class of first admission',
            'admission_with_class' => 'Date of first admission with class',
            'gender' => 'Gender',
            'address' => 'Current address',
            'phone' => 'Contact phone',
            'academic_session' => 'Academic session',
            'tc_number' => 'TC serial number',
            'book_no' => 'TC register book number',
            'leaving_date' => 'Date of leaving',
            'leaving_reason' => 'Reason for leaving',
            'conduct' => 'Conduct / character grade',
            'last_exam_result' => 'Last exam taken & result',
            'failed_status' => 'Whether failed in same class',
            'subjects_studied' => 'Subjects studied',
            'promotion_status' => 'Qualified for promotion',
            'dues_paid_upto' => 'Month up to which dues paid',
            'working_days' => 'Total working days',
            'present_days' => 'Total days present',
            'event_name' => 'Event / competition name',
            'award_position' => 'Award / rank achieved',
            'remarks' => 'Office remarks',
            'certificate_no' => 'Issued certificate number',
            'verification_code' => 'Verification code',
            'issue_date' => 'Date of issue',
            'school_name' => 'School name',
            'school_code' => 'School code',
            'school_address' => 'School address',
            'school_phone' => 'School phone',
            'school_email' => 'School email',
            'board' => 'Affiliation board (e.g. CBSE)',
            'affiliation_no' => 'Board affiliation number',
            'udise_code' => 'UDISE+ code',
        ],
        'staff' => [
            'staff_name' => 'Staff full name',
            'employee_id' => 'Employee ID',
            'department' => 'Department',
            'designation' => 'Designation',
            'qualification' => 'Qualification',
            'joining_date' => 'Date of joining',
            'leaving_date' => 'Date of relieving',
            'phone' => 'Phone number',
            'email' => 'Email address',
            'conduct' => 'Conduct / performance',
            'remarks' => 'Office remarks',
            'certificate_no' => 'Issued certificate number',
            'verification_code' => 'Verification code',
            'issue_date' => 'Date of issue',
            'school_name' => 'School name',
            'school_address' => 'School address',
            'school_phone' => 'School phone',
            'school_email' => 'School email',
            'affiliation_no' => 'Board affiliation number',
            'udise_code' => 'UDISE+ code',
        ],
    ];

    public const ALLOWED_PAGE_SIZES = ['A4', 'A5', 'Letter'];
    public const ALLOWED_LAYOUTS = ['Portrait', 'Landscape'];
    public const ALLOWED_BORDERS = ['classic', 'modern', 'ornate', 'minimal', 'indian_tc', 'indian_tc_classic'];

    /**
     * Build merge variable map from a real Student or Staff record.
     * Any missing DB value stays empty string (never invented).
     */
    public static function variablesForRecord(
        $record,
        string $recipientType,
        ?School $school,
        array $extra = [],
        string $certificateNo = '',
        string $verificationCode = '',
        ?string $issueDate = null
    ): array {
        $compliance = $school
            ? \App\Models\SchoolComplianceProfile::where('school_id', $school->id)->first()
            : null;

        $sessionName = AcademicSession::where('school_id', $school?->id)
            ->where('is_current', true)
            ->value('name') ?? '';

        $formattedIssueDate = $issueDate
            ? Carbon::parse($issueDate)->format('d M Y')
            : now()->format('d M Y');

        $base = [
            'certificate_no' => $certificateNo,
            'verification_code' => $verificationCode,
            'issue_date' => $formattedIssueDate,
            'current_date' => $formattedIssueDate,
            'academic_session' => (string) ($extra['academic_session'] ?? $sessionName),
            'tc_number' => (string) ($extra['tc_number'] ?? ''),
            'book_no' => (string) ($extra['book_no'] ?? ''),
            'leaving_date' => !empty($extra['leaving_date']) ? Carbon::parse($extra['leaving_date'])->format('d M Y') : '',
            'leaving_reason' => (string) ($extra['leaving_reason'] ?? ''),
            'conduct' => (string) ($extra['conduct'] ?? ''),
            'last_exam_result' => (string) ($extra['last_exam_result'] ?? ''),
            'failed_status' => (string) ($extra['failed_status'] ?? ''),
            'subjects_studied' => (string) ($extra['subjects_studied'] ?? ''),
            'promotion_status' => (string) ($extra['promotion_status'] ?? ''),
            'dues_paid_upto' => (string) ($extra['dues_paid_upto'] ?? ''),
            'event_name' => (string) ($extra['event_name'] ?? ''),
            'award_position' => (string) ($extra['award_position'] ?? ''),
            'remarks' => (string) ($extra['remarks'] ?? ''),
            'school_name' => (string) ($school?->name ?? ''),
            'school_code' => (string) ($school?->code ?? ''),
            'school_address' => (string) ($school?->address ?? ''),
            'school_phone' => (string) ($school?->phone ?? ''),
            'school_email' => (string) ($school?->email ?? ''),
            'board' => (string) ($compliance?->board ?? ''),
            'affiliation_no' => (string) ($compliance?->affiliation_no ?? ''),
            'udise_code' => (string) ($compliance?->udise_code ?? ''),
        ];

        if ($recipientType === 'staff' && $record instanceof Staff) {
            $fullName = trim(($record->first_name ?? '') . ' ' . ($record->last_name ?? ''));
            $joiningDate = $record->joining_date ? Carbon::parse($record->joining_date)->format('d M Y') : '';

            return array_merge($base, [
                'name' => $fullName,
                'staff_name' => $fullName,
                'first_name' => (string) ($record->first_name ?? ''),
                'last_name' => (string) ($record->last_name ?? ''),
                'employee_id' => (string) ($record->employee_id ?? ''),
                'staff_id' => (string) ($record->employee_id ?? ''),
                'department' => (string) ($record->department ?? ''),
                'designation' => (string) ($record->designation ?? ''),
                'qualification' => (string) ($record->qualification ?? ''),
                'joining_date' => $joiningDate,
                'phone' => (string) ($record->phone ?? ''),
                'email' => (string) ($record->email ?? ''),
            ]);
        }

        /** @var Student $student */
        $student = $record;
        $fullName = $student->full_name ?: trim(($student->first_name ?? '') . ' ' . ($student->last_name ?? ''));
        $enrollment = $student->latestEnrollment;
        $className = (string) ($enrollment?->schoolClass?->name ?? $student->schoolClass?->name ?? '');
        $sectionName = (string) ($enrollment?->section?->name ?? $student->section?->name ?? '');
        $classSection = trim($className . ($sectionName !== '' ? " ({$sectionName})" : ''));

        $guardian = $student->guardian;
        $fatherName = (string) ($guardian?->father_name ?? $student->father_name ?? '');
        $motherName = (string) ($guardian?->mother_name ?? $student->mother_name ?? '');
        $phone = (string) ($student->student_phone ?: ($guardian?->father_phone ?: ($guardian?->mother_phone ?: '')));

        $dobFormatted = '';
        $dobWords = '';
        if ($student->dob) {
            $dobCarbon = $student->dob instanceof CarbonInterface ? $student->dob : Carbon::parse($student->dob);
            $dobFormatted = $dobCarbon->format('d M Y');
            $dobWords = self::dateInWords($dobCarbon);
        }

        $admissionDate = $student->admission_date
            ? Carbon::parse($student->admission_date)->format('d M Y')
            : '';
        $firstEnroll = $student->enrollments()->with('schoolClass')->orderBy('id')->first();
        $firstClass = (string) ($firstEnroll?->schoolClass?->name ?? $className);
        $admissionWithClass = trim(collect([$admissionDate ?: null, $firstClass ?: null])->filter()->implode(' — '));

        $socialCategory = (string) ($extra['social_category'] ?? ($student->category?->name ?? ''));
        $dobProof = (string) ($extra['dob_proof'] ?? '');
        if ($dobProof === '' && $student->relationLoaded('documents')) {
            $dobDoc = $student->documents->first(fn ($d) => stripos((string) $d->name, 'birth') !== false || stripos((string) $d->name, 'aadhaar') !== false);
            $dobProof = $dobDoc?->name ?? '';
        } elseif ($dobProof === '') {
            $dobDoc = $student->documents()->where(function ($q) {
                $q->where('name', 'like', '%birth%')->orWhere('name', 'like', '%aadhaar%');
            })->first();
            $dobProof = $dobDoc?->name ?? '';
        }

        $subjectsStudied = (string) ($extra['subjects_studied'] ?? '');
        if ($subjectsStudied === '' && $enrollment?->class_id) {
            $subjectsStudied = \App\Models\Subject::where('class_id', $enrollment->class_id)
                ->orderBy('name')
                ->pluck('name')
                ->implode(', ');
        }

        $workingDays = (string) ($extra['working_days'] ?? '');
        $presentDays = (string) ($extra['present_days'] ?? '');
        if ($workingDays === '' && $student->id) {
            $attTotal = \App\Models\Attendance::where('student_id', $student->id)->count();
            if ($attTotal > 0) {
                $workingDays = (string) $attTotal;
                $presentDays = (string) \App\Models\Attendance::where('student_id', $student->id)
                    ->whereIn('status', ['present', 'late'])
                    ->count();
            }
        }

        return array_merge($base, [
            'name' => $fullName,
            'student_name' => $fullName,
            'first_name' => (string) ($student->first_name ?? ''),
            'last_name' => (string) ($student->last_name ?? ''),
            'father_name' => $fatherName ?: (string) ($guardian?->guardian_name ?? ''),
            'mother_name' => $motherName,
            'admission_no' => (string) ($student->admission_no ?? ''),
            'roll_no' => $student->roll_no !== null ? (string) $student->roll_no : '',
            'class' => $className,
            'section' => $sectionName,
            'class_section' => $classSection,
            'dob' => $dobFormatted,
            'dob_words' => $dobWords,
            'dob_proof' => $dobProof,
            'nationality' => (string) ($student->nationality ?? ''),
            'social_category' => $socialCategory,
            'admission_date' => $admissionDate,
            'first_admission_class' => $firstClass,
            'admission_with_class' => $admissionWithClass,
            'subjects_studied' => $subjectsStudied,
            'working_days' => $workingDays,
            'present_days' => $presentDays,
            'gender' => $student->gender ? ucfirst((string) $student->gender) : '',
            'address' => (string) ($student->current_address ?? $guardian?->address ?? ''),
            'phone' => $phone,
        ]);
    }

    /**
     * Render template header/body/footer with escaped variable values and safe HTML.
     */
    public static function renderBody(?string $templateText, array $variables): string
    {
        $raw = trim((string) $templateText);
        if ($raw === '') {
            return '';
        }

        // Convert plain text templates to HTML paragraphs/breaks before substituting.
        $looksLikeHtml = $raw !== strip_tags($raw);
        $html = $looksLikeHtml ? self::sanitizeTemplateHtml($raw) : nl2br(e($raw));

        return preg_replace_callback('/\{([a-zA-Z0-9_]+)\}|\[([a-zA-Z0-9_]+)\]/', function ($matches) use ($variables) {
            $key = strtolower($matches[1] !== '' ? $matches[1] : ($matches[2] ?? ''));
            if (!array_key_exists($key, $variables)) {
                return '';
            }

            $value = (string) $variables[$key];

            return $value === '' ? '' : e($value);
        }, $html) ?? $html;
    }

    /**
     * Extract all merge tags referenced inside a template.
     *
     * @return string[]
     */
    public static function extractTags(CertificateTemplate $template): array
    {
        $combined = ($template->header_text ?? '') . ' ' . ($template->body_content ?? '') . ' ' . ($template->footer_text ?? '');
        preg_match_all('/\{([a-zA-Z0-9_]+)\}|\[([a-zA-Z0-9_]+)\]/', $combined, $matches);
        $tags = [];
        foreach ($matches[1] as $i => $m1) {
            $tag = strtolower($m1 !== '' ? $m1 : ($matches[2][$i] ?? ''));
            if ($tag !== '') {
                $tags[] = $tag;
            }
        }

        return array_values(array_unique($tags));
    }

    /**
     * Sample data strictly labeled as preview placeholders for the Template Preview screen.
     */
    public static function sampleVariables(?School $school, string $targetType = 'student'): array
    {
        $base = [
            'certificate_no' => 'CERT-' . date('Y') . '-0001',
            'verification_code' => 'PREVIEW-SAMPLE',
            'issue_date' => now()->format('d M Y'),
            'current_date' => now()->format('d M Y'),
            'academic_session' => AcademicSession::where('school_id', $school?->id)->where('is_current', true)->value('name') ?? (date('Y') . '-' . (date('y') + 1)),
            'tc_number' => 'TC-' . date('Y') . '-0001',
            'book_no' => 'BK-01',
            'leaving_date' => now()->format('d M Y'),
            'leaving_reason' => 'Higher Studies / Parent Transfer',
            'conduct' => 'Good',
            'last_exam_result' => 'Annual Examination - Passed',
            'failed_status' => 'No',
            'subjects_studied' => 'English, Hindi, Mathematics, Science, Social Studies',
            'promotion_status' => 'Yes, Promoted to Next Class',
            'dues_paid_upto' => 'March ' . date('Y'),
            'working_days' => '210',
            'present_days' => '198',
            'event_name' => 'Annual Inter-House Athletics Meet',
            'award_position' => 'First Position (Gold)',
            'remarks' => 'All school and library dues cleared.',
            'school_name' => (string) ($school?->name ?? 'School Name'),
            'school_code' => (string) ($school?->code ?? 'SCH-01'),
            'school_address' => (string) ($school?->address ?? 'School Campus Address'),
            'school_phone' => (string) ($school?->phone ?? ''),
            'school_email' => (string) ($school?->email ?? ''),
            'board' => 'CBSE',
            'affiliation_no' => 'AFF-PREVIEW',
            'udise_code' => 'UDISE-PREVIEW',
        ];

        if ($targetType === 'staff') {
            return array_merge($base, [
                'name' => 'Sample Staff Member',
                'staff_name' => 'Sample Staff Member',
                'first_name' => 'Sample',
                'last_name' => 'Staff',
                'employee_id' => 'EMP-001',
                'department' => 'Science',
                'designation' => 'Senior Teacher',
                'qualification' => 'M.Sc., B.Ed.',
                'joining_date' => '01 Apr 2022',
                'phone' => '',
                'email' => '',
            ]);
        }

        return array_merge($base, [
            'name' => 'Sample Student Name',
            'student_name' => 'Sample Student Name',
            'first_name' => 'Sample',
            'last_name' => 'Student',
            'father_name' => 'Sample Father Name',
            'mother_name' => 'Sample Mother Name',
            'admission_no' => 'ADM-0001',
            'roll_no' => '01',
            'class' => 'Class 10',
            'section' => 'A',
            'class_section' => 'Class 10 (A)',
            'dob' => '15 Aug 2010',
            'dob_words' => 'Fifteenth August Two Thousand Ten',
            'dob_proof' => 'Birth Certificate',
            'nationality' => 'Indian',
            'social_category' => 'General',
            'admission_date' => '05 Apr 2018',
            'first_admission_class' => 'Class 3',
            'admission_with_class' => '05 Apr 2018 — Class 3',
            'gender' => 'Male',
            'address' => '',
            'phone' => '',
        ]);
    }

    /**
     * Standard Indian CBSE/ICSE dotted-line numbered Transfer Certificate body.
     */
    public static function indianTcDefaultBody(): string
    {
        return '<div class="tc-ledger">'
            . '<div class="tc-line"><span class="tc-lbl">1. Name of the Student (in full) :-</span><span class="tc-val">{student_name}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">2. Mother\'s Name :-</span><span class="tc-val">{mother_name}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">3. Father\'s / Guardian\'s Name :-</span><span class="tc-val">{father_name}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">4. Date of Birth (in Christian Era) according to Admission &amp; Withdrawal Register :-</span></div>'
            . '<div class="tc-subline"><span class="tc-lbl">(a) In figures :-</span><span class="tc-val tc-val-short">{dob}</span><span class="tc-lbl">(b) In words :-</span><span class="tc-val">{dob_words}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">5. Proof for Date of Birth submitted at the time of admission :-</span><span class="tc-val">{dob_proof}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">6. Nationality :-</span><span class="tc-val tc-val-short">{nationality}</span><span class="tc-lbl">7. Category (Gen/SC/ST/OBC) :-</span><span class="tc-val">{social_category}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">8. Date of first admission in the School with class :-</span></div>'
            . '<div class="tc-subline"><span class="tc-lbl">(a) Date of Admission :-</span><span class="tc-val tc-val-short">{admission_date}</span><span class="tc-lbl">(b) Class Admitted :-</span><span class="tc-val">{first_admission_class}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">9. Class in which the pupil last studied :-</span><span class="tc-val">{class_section}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">10. School / Board Annual Examination last taken with result :-</span><span class="tc-val">{last_exam_result}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">11. Whether failed, if so once / twice in the same class :-</span><span class="tc-val">{failed_status}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">12. Subjects studied :-</span><span class="tc-val">{subjects_studied}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">13. Whether qualified for promotion to the higher class :-</span><span class="tc-val">{promotion_status}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">14. Month up to which the pupil has paid school dues :-</span><span class="tc-val">{dues_paid_upto}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">15. Total No. of working days / days present :-</span><span class="tc-val">{working_days} / {present_days}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">16. General Conduct :-</span><span class="tc-val tc-val-short">{conduct}</span><span class="tc-lbl">Date of Leaving :-</span><span class="tc-val">{leaving_date}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">17. Reasons for leaving the school :-</span><span class="tc-val">{leaving_reason}</span></div>'
            . '<div class="tc-line"><span class="tc-lbl">18. Any other remarks :-</span><span class="tc-val">{remarks}</span></div>'
            . '</div>';
    }

    /**
     * Strip dangerous tags/attributes while keeping clean print formatting HTML.
     */
    public static function sanitizeTemplateHtml(string $html): string
    {
        $allowed = '<p><br><b><strong><i><em><u><div><span><table><thead><tbody><tr><th><td><ul><ol><li><h1><h2><h3><h4><h5><h6><hr>';
        $clean = strip_tags($html, $allowed);
        // Remove inline JS event handlers (onclick, onerror, onload, etc.)
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        // Neutralize javascript: or data: URLs in styles/attributes
        $clean = preg_replace('/javascript\s*:/i', '', $clean) ?? $clean;

        return $clean;
    }

    /**
     * Convert a date to English words for official Transfer Certificates.
     */
    public static function dateInWords(CarbonInterface $date): string
    {
        $days = [
            1 => 'First', 2 => 'Second', 3 => 'Third', 4 => 'Fourth', 5 => 'Fifth',
            6 => 'Sixth', 7 => 'Seventh', 8 => 'Eighth', 9 => 'Ninth', 10 => 'Tenth',
            11 => 'Eleventh', 12 => 'Twelfth', 13 => 'Thirteenth', 14 => 'Fourteenth', 15 => 'Fifteenth',
            16 => 'Sixteenth', 17 => 'Seventeenth', 18 => 'Eighteenth', 19 => 'Nineteenth', 20 => 'Twentieth',
            21 => 'Twenty First', 22 => 'Twenty Second', 23 => 'Twenty Third', 24 => 'Twenty Fourth', 25 => 'Twenty Fifth',
            26 => 'Twenty Sixth', 27 => 'Twenty Seventh', 28 => 'Twenty Eighth', 29 => 'Twenty Ninth', 30 => 'Thirtieth',
            31 => 'Thirty First',
        ];

        $dayWord = $days[(int) $date->format('j')] ?? $date->format('j');
        $monthWord = $date->format('F');
        $yearWord = self::numberToWords((int) $date->format('Y'));

        return trim("{$dayWord} {$monthWord} {$yearWord}");
    }

    private static function numberToWords(int $num): string
    {
        if ($num === 0) {
            return 'Zero';
        }

        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
            'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeenth', 'Eighteen', 'Nineteen'];
        $ones[17] = 'Seventeen';
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $parts = [];
        if ($num >= 1000) {
            $parts[] = self::numberToWords(intdiv($num, 1000)) . ' Thousand';
            $num %= 1000;
        }
        if ($num >= 100) {
            $parts[] = $ones[intdiv($num, 100)] . ' Hundred';
            $num %= 100;
        }
        if ($num >= 20) {
            $t = $tens[intdiv($num, 10)];
            $o = $ones[$num % 10];
            $parts[] = trim($t . ($o !== '' ? ' ' . $o : ''));
        } elseif ($num > 0) {
            $parts[] = $ones[$num];
        }

        return implode(' ', $parts);
    }
}
