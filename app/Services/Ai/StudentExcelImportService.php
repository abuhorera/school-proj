<?php

namespace App\Services\Ai;

use App\Models\AcademicSession;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\Students\AdmissionNumberGenerator;
use App\Support\ModuleAccess;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Generates Excel (.xlsx) student import templates and imports filled .xlsx / .csv
 * files uploaded through the AI chat box with strict required-field validation.
 */
class StudentExcelImportService
{
    public const REQUIRED_COLUMNS = [
        'first_name',
        'class_name',
        'section_name',
        'roll_no',
        'gender',
        'date_of_birth',
        'father_name',
        'father_phone',
    ];

    public const TEMPLATE_HEADERS = [
        'first_name*',
        'last_name',
        'class_name*',
        'section_name*',
        'roll_no*',
        'gender*',
        'date_of_birth*',
        'father_name*',
        'father_phone*',
        'admission_no',
        'mother_name',
        'parent_email',
        'address',
    ];

    private const HEADER_ALIASES = [
        'first' => 'first_name',
        'firstname' => 'first_name',
        'student_name' => 'first_name',
        'last' => 'last_name',
        'lastname' => 'last_name',
        'class' => 'class_name',
        'school_class' => 'class_name',
        'section' => 'section_name',
        'roll' => 'roll_no',
        'roll_number' => 'roll_no',
        'dob' => 'date_of_birth',
        'birth_date' => 'date_of_birth',
        'father' => 'father_name',
        'phone' => 'father_phone',
        'mobile' => 'father_phone',
        'parent_phone' => 'father_phone',
        'adm_no' => 'admission_no',
        'admission_number' => 'admission_no',
        'email' => 'parent_email',
    ];

    public function __construct(private AdmissionNumberGenerator $admissionGenerator)
    {
    }

    public function canImport(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return ModuleAccess::isUnrestricted($user) || ModuleAccess::allows($user, 'students', 'create');
    }

    public function buildTemplateWorkbook(): string
    {
        $classes = SchoolClass::with('sections')->orderBy('name')->get();

        $instructions = [
            ['Field / Column', 'Required?', 'Format / Example & Notes'],
            ['first_name*', 'YES', 'Student first name (e.g. Aarav)'],
            ['last_name', 'No', 'Student last name (e.g. Sharma)'],
            ['class_name*', 'YES', 'Exact Class Name from list below (e.g. Class 5)'],
            ['section_name*', 'YES', 'Exact Section Name for that class (e.g. A)'],
            ['roll_no*', 'YES', 'Unique roll number inside class & section (e.g. 1)'],
            ['gender*', 'YES', 'Male, Female, or Other'],
            ['date_of_birth*', 'YES', 'YYYY-MM-DD (e.g. 2015-08-14)'],
            ['father_name*', 'YES', 'Father full name (e.g. Rajesh Sharma)'],
            ['father_phone*', 'YES', 'Father contact number (e.g. 9876543210)'],
            ['admission_no', 'No', 'Leave blank to auto-generate, or enter unique Admission No'],
            ['mother_name', 'No', 'Mother full name'],
            ['parent_email', 'No', 'Optional parent email'],
            ['address', 'No', 'Optional residential address'],
            ['', '', ''],
            ['Available Classes', 'Sections', ''],
        ];

        if ($classes->isEmpty()) {
            $instructions[] = ['No classes configured yet', 'Create classes in Academics first', ''];
        } else {
            foreach ($classes as $cls) {
                $secs = $cls->sections->pluck('name')->implode(', ');
                $instructions[] = [$cls->name, $secs !== '' ? $secs : '(No sections)', ''];
            }
        }

        return SimpleXlsx::build([
            'Students' => [self::TEMPLATE_HEADERS],
            'Instructions & Classes' => $instructions,
        ]);
    }

    /**
     * Validate and atomically import students from an uploaded .xlsx or .csv file.
     *
     * @return array{success: bool, imported_count: int, reply: string}
     */
    public function importFromFile(UploadedFile $file, ?User $user): array
    {
        if (!$this->canImport($user)) {
            return [
                'success' => false,
                'imported_count' => 0,
                'reply' => '🚫 Aapko students import karne ki permission nahi hai (`students.create` access required).',
            ];
        }

        try {
            $rows = SimpleXlsx::readRows($file->getRealPath(), $file->getClientOriginalExtension());
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'imported_count' => 0,
                'reply' => '❌ File read nahi ho saki: ' . $e->getMessage(),
            ];
        }

        if (count($rows) < 1) {
            return [
                'success' => false,
                'imported_count' => 0,
                'reply' => '⚠️ Uploaded Excel file khali hai. Pehle [📥 Download Student Import Excel Template](/school/knowledge-base/chatbot/student-import-template) download karke rows fill karein.',
            ];
        }

        $headerMap = $this->mapHeaders($rows[0]);
        $missingColumns = array_values(array_diff(self::REQUIRED_COLUMNS, array_values($headerMap)));
        if (!empty($missingColumns)) {
            $cols = implode(', ', array_map(fn ($c) => "**{$c}**", $missingColumns));
            return [
                'success' => false,
                'imported_count' => 0,
                'reply' => "⚠️ Excel file ke header me yeh required columns missing hain: {$cols}.\n\nSahi format ke liye [📥 Download Student Import Excel Template](/school/knowledge-base/chatbot/student-import-template) use karein.",
            ];
        }

        $dataRows = array_slice($rows, 1);
        $records = [];
        foreach ($dataRows as $offset => $rawRow) {
            $assoc = $this->rowToAssoc($rawRow, $headerMap);
            if ($this->isBlankRow($assoc)) {
                continue;
            }
            $records[] = [
                'row_number' => $offset + 2,
                'data' => $assoc,
            ];
        }

        if (empty($records)) {
            return [
                'success' => false,
                'imported_count' => 0,
                'reply' => '⚠️ Excel file me sirf header row mili — koi student record row fill nahi ki gayi hai. Row 2 se student data fill karke dubara upload karein.',
            ];
        }

        $session = AcademicSession::where('is_current', true)->first() ?? AcademicSession::first();
        $sessionId = $session?->id ?? 1;
        $classes = SchoolClass::with('sections')->get();
        $classesByLower = $classes->keyBy(fn ($c) => mb_strtolower(trim($c->name)));

        $rowErrors = [];
        $preparedRows = [];
        $seenAdmissionNos = [];
        $seenClassRolls = [];

        foreach ($records as $entry) {
            $rowNum = $entry['row_number'];
            $d = $entry['data'];
            $issues = [];
            $missingFields = [];

            foreach (self::REQUIRED_COLUMNS as $req) {
                if (trim((string) ($d[$req] ?? '')) === '') {
                    $missingFields[] = $req;
                }
            }

            if (!empty($missingFields)) {
                $list = implode(', ', array_map(fn ($f) => "**{$f}**", $missingFields));
                $issues[] = "Yeh required data fill karna zaruri hai: {$list}";
            }

            // Class & Section lookup (checked whenever provided, even if other fields are missing)
            $rawClass = trim((string) ($d['class_name'] ?? ''));
            $rawSection = trim((string) ($d['section_name'] ?? ''));
            /** @var SchoolClass|null $schoolClass */
            $schoolClass = null;
            /** @var Section|null $section */
            $section = null;

            if ($rawClass !== '') {
                $schoolClass = $classesByLower->get(mb_strtolower($rawClass));
                if (!$schoolClass) {
                    $available = $classes->pluck('name')->take(10)->implode(', ');
                    $hint = $available !== '' ? " (Available classes: {$available})" : '';
                    $issues[] = "**class_name** (`{$rawClass}`) sahi nahi hai — exact class name likhein{$hint}";
                } elseif ($rawSection !== '') {
                    $sectionKey = mb_strtolower($rawSection);
                    $section = $schoolClass->sections->first(fn ($s) => mb_strtolower(trim($s->name)) === $sectionKey);
                    if (!$section) {
                        $secList = $schoolClass->sections->pluck('name')->implode(', ');
                        $hint = $secList !== '' ? " (Available sections in {$schoolClass->name}: {$secList})" : '';
                        $issues[] = "**section_name** (`{$rawSection}`) class **{$schoolClass->name}** me nahi hai{$hint}";
                    }
                }
            }

            // Gender validation (independent)
            $rawGender = trim((string) ($d['gender'] ?? ''));
            $genderNorm = ucfirst(strtolower($rawGender));
            if ($rawGender !== '' && !in_array($genderNorm, ['Male', 'Female', 'Other'], true)) {
                $issues[] = "**gender** (`{$rawGender}`) galat hai — format `Male`, `Female`, ya `Other` hona chahiye";
            }

            // Date of birth validation (independent)
            $rawDob = trim((string) ($d['date_of_birth'] ?? ''));
            $dob = $rawDob !== '' ? $this->parseDate($rawDob) : null;
            if ($rawDob !== '' && $dob === null) {
                $issues[] = "**date_of_birth** (`{$rawDob}`) galat hai — format `YYYY-MM-DD` (jaise `2015-08-14`) hona chahiye";
            }

            // Father phone format check (independent)
            $rawPhone = trim((string) ($d['father_phone'] ?? ''));
            if ($rawPhone !== '' && strlen(preg_replace('/\D+/', '', $rawPhone) ?? '') < 7) {
                $issues[] = "**father_phone** (`{$rawPhone}`) galat hai — kam se kam 7-10 digit mobile number likhein (e.g. `9876543210`)";
            }

            // Optional parent email format check (independent)
            $rawEmail = trim((string) ($d['parent_email'] ?? ''));
            if ($rawEmail !== '' && !filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
                $issues[] = "**parent_email** (`{$rawEmail}`) valid email format me hona chahiye (e.g. `parent@example.com`)";
            }

            // Roll number uniqueness (checked whenever class, section & roll_no are valid)
            $rollNo = trim((string) ($d['roll_no'] ?? ''));
            if ($schoolClass && $section && $rollNo !== '') {
                $rollKey = "{$schoolClass->id}:{$section->id}:" . mb_strtolower($rollNo);
                if (isset($seenClassRolls[$rollKey])) {
                    $issues[] = "**roll_no** (`{$rollNo}`) iss Excel sheet me duplicate hai ({$schoolClass->name} - {$section->name})";
                } else {
                    $seenClassRolls[$rollKey] = true;
                    $rollExists = StudentEnrollment::where('class_id', $schoolClass->id)
                        ->where('section_id', $section->id)
                        ->where('session_id', $sessionId)
                        ->whereHas('student', fn ($q) => $q->where('roll_no', $rollNo))
                        ->exists();
                    if ($rollExists) {
                        $issues[] = "**roll_no** (`{$rollNo}`) pehle se {$schoolClass->name} - {$section->name} me assigned hai";
                    }
                }
            }

            // Optional Admission No uniqueness check (independent)
            $admNo = trim((string) ($d['admission_no'] ?? ''));
            if ($admNo !== '') {
                $admLower = mb_strtolower($admNo);
                if (isset($seenAdmissionNos[$admLower])) {
                    $issues[] = "**admission_no** (`{$admNo}`) iss Excel sheet me duplicate hai";
                } else {
                    $seenAdmissionNos[$admLower] = true;
                    if (Student::withTrashed()->where('admission_no', $admNo)->exists()) {
                        $issues[] = "**admission_no** (`{$admNo}`) pehle se database me maujood hai (blank chhodne par auto-generate hoga)";
                    }
                }
            }

            if (!empty($issues)) {
                $joined = implode("\n  - ", $issues);
                $rowErrors[] = "- **Row {$rowNum}:**\n  - {$joined}";
                continue;
            }

            $preparedRows[] = [
                'data' => $d,
                'class_id' => $schoolClass->id,
                'class_name' => $schoolClass->name,
                'section_id' => $section->id,
                'section_name' => $section->name,
                'gender' => $genderNorm,
                'dob' => $dob,
                'roll_no' => $rollNo,
                'admission_no' => $admNo,
            ];
        }

        if (!empty($rowErrors)) {
            $availableClassesText = $classes->map(function ($c) {
                $secs = $c->sections->pluck('name')->implode('/');
                return $secs !== '' ? "{$c->name} ({$secs})" : $c->name;
            })->take(10)->implode(', ');

            $formatGuide = "\n\n**Sahi Data Format Guide:**\n"
                . ($availableClassesText !== '' ? "- **class_name & section_name:** {$availableClassesText}\n" : '')
                . "- **gender:** `Male`, `Female`, ya `Other`\n"
                . "- **date_of_birth:** `YYYY-MM-DD` (e.g. `2015-08-14`)\n"
                . "- **father_phone:** 10-digit number (e.g. `9876543210`)\n"
                . "- **admission_no:** Optional (blank chhodne par auto-generate hoga)";

            return [
                'success' => false,
                'imported_count' => 0,
                'reply' => "⚠️ **Import roka gaya — ek saath sabhi errors check kar lein:**\n"
                    . implode("\n", array_slice($rowErrors, 0, 15))
                    . (count($rowErrors) > 15 ? "\n- ...aur " . (count($rowErrors) - 15) . ' more rows.' : '')
                    . $formatGuide
                    . "\n\nSabhi fields ek baar me sahi karke file dubara upload karein.",
            ];
        }

        $imported = DB::transaction(function () use ($preparedRows, $sessionId) {
            $school = School::first();
            $schoolId = $school->id ?? 1;
            $created = [];

            foreach ($preparedRows as $row) {
                $d = $row['data'];
                $admNo = $row['admission_no'] !== ''
                    ? $row['admission_no']
                    : $this->admissionGenerator->claimNext();

                if ($row['admission_no'] !== '') {
                    $this->admissionGenerator->syncSequence($admNo);
                }

                $student = Student::create([
                    'school_id' => $schoolId,
                    'admission_no' => $admNo,
                    'roll_no' => $row['roll_no'],
                    'first_name' => trim($d['first_name']),
                    'last_name' => trim((string) ($d['last_name'] ?? '')) ?: null,
                    'gender' => $row['gender'],
                    'dob' => $row['dob'],
                    'current_address' => trim((string) ($d['address'] ?? '')) ?: null,
                    'permanent_address' => trim((string) ($d['address'] ?? '')) ?: null,
                    'admission_date' => now()->format('Y-m-d'),
                    'status' => 'active',
                ]);

                Guardian::create([
                    'student_id' => $student->id,
                    'father_name' => trim($d['father_name']),
                    'father_phone' => trim($d['father_phone']),
                    'mother_name' => trim((string) ($d['mother_name'] ?? '')) ?: null,
                    'parent_email' => trim((string) ($d['parent_email'] ?? '')) ?: null,
                    'guardian_is' => 'father',
                    'guardian_name' => trim($d['father_name']),
                    'guardian_relation' => 'Father',
                    'guardian_phone' => trim($d['father_phone']),
                    'emergency_contact_phone' => trim($d['father_phone']),
                    'guardian_address' => trim((string) ($d['address'] ?? '')) ?: null,
                    'address' => trim((string) ($d['address'] ?? '')) ?: null,
                ]);

                StudentEnrollment::create([
                    'student_id' => $student->id,
                    'session_id' => $sessionId,
                    'class_id' => $row['class_id'],
                    'section_id' => $row['section_id'],
                    'enrolled_at' => now()->format('Y-m-d'),
                ]);

                $created[] = "{$student->first_name}" . ($student->last_name ? " {$student->last_name}" : '')
                    . " (`{$student->admission_no}`, {$row['class_name']} - {$row['section_name']})";
            }

            return $created;
        });

        $count = count($imported);
        $preview = implode("\n", array_map(fn ($item, $i) => ($i + 1) . ". {$item}", array_slice($imported, 0, 10), array_keys(array_slice($imported, 0, 10))));
        $more = $count > 10 ? "\n...aur " . ($count - 10) . ' more students.' : '';

        return [
            'success' => true,
            'imported_count' => $count,
            'reply' => "✅ **{$count} student(s) database me successfully import ho gaye!**\n{$preview}{$more}",
        ];
    }

    /**
     * @param  array<int, string>  $headerRow
     * @return array<int, string>
     */
    private function mapHeaders(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $idx => $raw) {
            $norm = strtolower(trim(str_replace('*', '', $raw)));
            $norm = preg_replace('/[\s\-]+/', '_', $norm) ?? $norm;
            $norm = trim($norm, '_');
            if ($norm === '') {
                continue;
            }
            $map[$idx] = self::HEADER_ALIASES[$norm] ?? $norm;
        }

        return $map;
    }

    /**
     * @param  array<int, string>  $rawRow
     * @param  array<int, string>  $headerMap
     * @return array<string, string>
     */
    private function rowToAssoc(array $rawRow, array $headerMap): array
    {
        $assoc = [];
        foreach ($headerMap as $idx => $col) {
            $assoc[$col] = trim((string) ($rawRow[$idx] ?? ''));
        }

        return $assoc;
    }

    private function isBlankRow(array $assoc): bool
    {
        foreach ($assoc as $val) {
            if (trim((string) $val) !== '') {
                return false;
            }
        }

        return true;
    }

    private function parseDate(string $value): ?string
    {
        $v = trim($value);
        if ($v === '') {
            return null;
        }

        // Handle Excel serial date numbers (e.g. 42230)
        if (is_numeric($v) && (float) $v > 1000 && (float) $v < 100000) {
            try {
                return Carbon::create(1899, 12, 30, 0, 0, 0)->addDays((int) floor((float) $v))->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d', 'm/d/Y'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $v);
                if ($dt !== false && $dt->format($fmt) === $v) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        try {
            return Carbon::parse($v)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
