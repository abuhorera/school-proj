<?php

namespace App\Services\Ai;

use App\Models\Department;
use App\Models\Designation;
use App\Models\School;
use App\Models\Staff;
use App\Models\StaffSalary;
use App\Models\User;
use App\Support\ModuleAccess;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Generates Excel (.xlsx) Staff/Teacher import templates and imports filled .xlsx / .csv
 * files uploaded through the AI chat box with single-pass validation.
 */
class StaffExcelImportService
{
    public const REQUIRED_COLUMNS = [
        'first_name',
        'email',
        'designation',
        'department',
    ];

    public const TEMPLATE_HEADERS = [
        'first_name*',
        'last_name',
        'email*',
        'designation*',
        'department*',
        'employee_id',
        'phone',
        'qualification',
        'joining_date',
        'basic_salary',
        'create_login',
    ];

    private const HEADER_ALIASES = [
        'first' => 'first_name',
        'firstname' => 'first_name',
        'teacher_name' => 'first_name',
        'staff_name' => 'first_name',
        'last' => 'last_name',
        'lastname' => 'last_name',
        'mail' => 'email',
        'role' => 'designation',
        'dept' => 'department',
        'emp_id' => 'employee_id',
        'emp_code' => 'employee_id',
        'mobile' => 'phone',
        'salary' => 'basic_salary',
        'login' => 'create_login',
    ];

    public function canImport(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return ModuleAccess::isUnrestricted($user) || ModuleAccess::allows($user, 'hr', 'create');
    }

    /**
     * Detect whether an uploaded sheet looks like a Staff/Teacher import file.
     *
     * @param  array<int, string>  $headerRow
     */
    public static function looksLikeStaffHeader(array $headerRow): bool
    {
        $joined = strtolower(implode(' ', $headerRow));

        return str_contains($joined, 'designation')
            || str_contains($joined, 'department')
            || str_contains($joined, 'employee_id')
            || str_contains($joined, 'emp_id');
    }

    public function buildTemplateWorkbook(): string
    {
        $departments = Department::where('school_id', 1)->orderBy('name')->pluck('name')->all();
        $designations = Designation::where('school_id', 1)->orderBy('name')->pluck('name')->all();

        $instructions = [
            ['Field / Column', 'Required?', 'Format / Example & Notes'],
            ['first_name*', 'YES', 'Teacher/Staff first name (e.g. Priya)'],
            ['last_name', 'No', 'Last name (e.g. Nair)'],
            ['email*', 'YES', 'Valid unique email (e.g. priya.nair@school.edu)'],
            ['designation*', 'YES', 'Designation (e.g. PGT Mathematics, Class Teacher)'],
            ['department*', 'YES', 'Department (e.g. Academics, Science, Administration)'],
            ['employee_id', 'No', 'Leave blank to auto-generate (EMP-001), or enter unique ID'],
            ['phone', 'No', '10-digit mobile number'],
            ['qualification', 'No', 'e.g. M.Sc, B.Ed'],
            ['joining_date', 'No', 'YYYY-MM-DD (blank defaults to today)'],
            ['basic_salary', 'No', 'Numeric amount (e.g. 35000). Leave blank if set later.'],
            ['create_login', 'No', 'Yes or No (Yes creates a TEACHER portal login)'],
            ['', '', ''],
            ['Configured Departments', 'Configured Designations', ''],
        ];

        $maxLen = max(count($departments), count($designations));
        for ($i = 0; $i < $maxLen; $i++) {
            $instructions[] = [$departments[$i] ?? '', $designations[$i] ?? '', ''];
        }

        return SimpleXlsx::build([
            'Staff' => [self::TEMPLATE_HEADERS],
            'Instructions & Lists' => $instructions,
        ]);
    }

    /**
     * Validate all rows in one pass and atomically import staff/teacher records.
     *
     * @return array{success: bool, imported_count: int, reply: string}
     */
    public function importFromFile(UploadedFile $file, ?User $user): array
    {
        if (!$this->canImport($user)) {
            return [
                'success' => false,
                'imported_count' => 0,
                'reply' => '🚫 Aapko staff / teachers import karne ki permission nahi hai (`hr.create` access required).',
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
                'reply' => '⚠️ Uploaded Excel file khali hai. Pehle [📥 Download Staff/Teacher Import Excel (.xlsx)](/school/knowledge-base/chatbot/staff-import-template) download karke fill karein.',
            ];
        }

        $headerMap = $this->mapHeaders($rows[0]);
        $missingColumns = array_values(array_diff(self::REQUIRED_COLUMNS, array_values($headerMap)));
        if (!empty($missingColumns)) {
            $cols = implode(', ', array_map(fn ($c) => "**{$c}**", $missingColumns));
            return [
                'success' => false,
                'imported_count' => 0,
                'reply' => "⚠️ Staff Excel header me yeh required columns missing hain: {$cols}.\n\nSahi format ke liye [📥 Download Staff/Teacher Import Excel (.xlsx)](/school/knowledge-base/chatbot/staff-import-template) use karein.",
            ];
        }

        $records = [];
        foreach (array_slice($rows, 1) as $offset => $rawRow) {
            $assoc = $this->rowToAssoc($rawRow, $headerMap);
            if ($this->isBlankRow($assoc)) {
                continue;
            }
            $records[] = ['row_number' => $offset + 2, 'data' => $assoc];
        }

        if (empty($records)) {
            return [
                'success' => false,
                'imported_count' => 0,
                'reply' => '⚠️ Excel file me sirf header row mili — koi staff/teacher row fill nahi ki gayi hai.',
            ];
        }

        $rowErrors = [];
        $preparedRows = [];
        $seenEmpIds = [];
        $seenEmails = [];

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

            $email = strtolower(trim((string) ($d['email'] ?? '')));
            if ($email !== '') {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $issues[] = "**email** (`{$email}`) valid email format me hona chahiye (e.g. `teacher@school.edu`)";
                } elseif (isset($seenEmails[$email])) {
                    $issues[] = "**email** (`{$email}`) iss Excel sheet me duplicate hai";
                } else {
                    $seenEmails[$email] = true;
                    if (Staff::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                        $issues[] = "**email** (`{$email}`) pehle se staff directory me registered hai";
                    }
                }
            }

            $empId = trim((string) ($d['employee_id'] ?? ''));
            if ($empId !== '') {
                $empLower = mb_strtolower($empId);
                if (isset($seenEmpIds[$empLower])) {
                    $issues[] = "**employee_id** (`{$empId}`) iss Excel sheet me duplicate hai";
                } else {
                    $seenEmpIds[$empLower] = true;
                    if (Staff::where('employee_id', $empId)->exists()) {
                        $issues[] = "**employee_id** (`{$empId}`) pehle se database me maujood hai";
                    }
                }
            }

            $rawPhone = trim((string) ($d['phone'] ?? ''));
            if ($rawPhone !== '' && strlen(preg_replace('/\D+/', '', $rawPhone) ?? '') < 7) {
                $issues[] = "**phone** (`{$rawPhone}`) kam se kam 7-10 digit mobile number hona chahiye";
            }

            $rawSalary = trim((string) ($d['basic_salary'] ?? ''));
            if ($rawSalary !== '' && (!is_numeric($rawSalary) || (float) $rawSalary < 0)) {
                $issues[] = "**basic_salary** (`{$rawSalary}`) valid non-negative number hona chahiye (e.g. `35000`)";
            }

            $rawJoin = trim((string) ($d['joining_date'] ?? ''));
            $joiningDate = $rawJoin !== '' ? $this->parseDate($rawJoin) : now()->toDateString();
            if ($rawJoin !== '' && $joiningDate === null) {
                $issues[] = "**joining_date** (`{$rawJoin}`) invalid hai — format `YYYY-MM-DD` (e.g. `2026-04-01`) hona chahiye";
            }

            $rawLogin = strtolower(trim((string) ($d['create_login'] ?? 'no')));
            $createLogin = in_array($rawLogin, ['yes', 'y', '1', 'true'], true);
            if ($rawLogin !== '' && !in_array($rawLogin, ['yes', 'y', '1', 'true', 'no', 'n', '0', 'false'], true)) {
                $issues[] = "**create_login** (`{$d['create_login']}`) sirf `Yes` ya `No` hona chahiye";
            }

            if (!empty($issues)) {
                $rowErrors[] = "- **Row {$rowNum}:**\n  - " . implode("\n  - ", $issues);
                continue;
            }

            $preparedRows[] = [
                'data' => $d,
                'email' => $email,
                'employee_id' => $empId,
                'joining_date' => $joiningDate,
                'basic_salary' => $rawSalary !== '' ? (float) $rawSalary : null,
                'create_login' => $createLogin,
            ];
        }

        if (!empty($rowErrors)) {
            $formatGuide = "\n\n**Sahi Data Format Guide:**\n"
                . "- **email:** Unique valid email (`teacher@school.edu`)\n"
                . "- **joining_date:** `YYYY-MM-DD` (optional, blank = today)\n"
                . "- **basic_salary:** Numeric value (`35000`, optional)\n"
                . '- **create_login:** `Yes` ya `No` (`Yes` par TEACHER login banega)';

            return [
                'success' => false,
                'imported_count' => 0,
                'reply' => "⚠️ **Staff import roka gaya — ek saath sabhi errors check kar lein:**\n"
                    . implode("\n", array_slice($rowErrors, 0, 15))
                    . $formatGuide
                    . "\n\nSabhi fields sahi karke file dubara upload karein.",
            ];
        }

        $imported = DB::transaction(function () use ($preparedRows) {
            $schoolId = School::first()->id ?? 1;
            $seq = Staff::count();
            $created = [];

            foreach ($preparedRows as $row) {
                $d = $row['data'];
                $empId = $row['employee_id'];
                if ($empId === '') {
                    do {
                        $seq++;
                        $empId = 'EMP-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
                    } while (Staff::where('employee_id', $empId)->exists());
                }

                $userId = null;
                if ($row['create_login']) {
                    $existingUser = User::whereRaw('LOWER(email) = ?', [$row['email']])->first();
                    if (!$existingUser) {
                        $newUser = User::create([
                            'name' => trim($d['first_name'] . ' ' . ($d['last_name'] ?? '')),
                            'email' => $row['email'],
                            'password' => Hash::make('password'),
                            'role' => 'TEACHER',
                            'school_id' => $schoolId,
                            'must_change_password' => true,
                            'is_active' => true,
                        ]);
                        $userId = $newUser->id;
                    } elseif ($existingUser->isTeacher() && !Staff::where('user_id', $existingUser->id)->exists()) {
                        $userId = $existingUser->id;
                    }
                }

                $staff = Staff::create([
                    'school_id' => $schoolId,
                    'user_id' => $userId,
                    'employee_id' => $empId,
                    'first_name' => trim($d['first_name']),
                    'last_name' => trim((string) ($d['last_name'] ?? '')) ?: null,
                    'email' => $row['email'],
                    'phone' => trim((string) ($d['phone'] ?? '')) ?: null,
                    'designation' => trim($d['designation']),
                    'department' => trim($d['department']),
                    'qualification' => trim((string) ($d['qualification'] ?? '')) ?: null,
                    'joining_date' => $row['joining_date'],
                    'basic_salary' => $row['basic_salary'] ?? 0,
                    'status' => 'active',
                ]);

                if ($row['basic_salary'] !== null) {
                    StaffSalary::create([
                        'school_id' => $schoolId,
                        'staff_id' => $staff->id,
                        'basic_salary' => $row['basic_salary'],
                        'total_allowances' => 0,
                        'total_deductions' => 0,
                        'net_salary' => $row['basic_salary'],
                        'payment_method' => 'Bank Transfer',
                    ]);
                }

                $loginNote = $userId ? ', login created' : '';
                $created[] = "{$staff->first_name}" . ($staff->last_name ? " {$staff->last_name}" : '')
                    . " (`{$staff->employee_id}`, {$staff->designation}{$loginNote})";
            }

            return $created;
        });

        $count = count($imported);
        $preview = implode("\n", array_map(fn ($item, $i) => ($i + 1) . ". {$item}", array_slice($imported, 0, 10), array_keys(array_slice($imported, 0, 10))));

        return [
            'success' => true,
            'imported_count' => $count,
            'reply' => "✅ **{$count} staff/teacher member(s) database me successfully import ho gaye!**\n{$preview}",
        ];
    }

    private function mapHeaders(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $idx => $raw) {
            $norm = strtolower(trim(str_replace('*', '', $raw)));
            $norm = preg_replace('/[\s\-]+/', '_', $norm) ?? $norm;
            $norm = trim($norm, '_');
            if ($norm !== '') {
                $map[$idx] = self::HEADER_ALIASES[$norm] ?? $norm;
            }
        }

        return $map;
    }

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
        if (is_numeric($v) && (float) $v > 1000 && (float) $v < 100000) {
            try {
                return Carbon::create(1899, 12, 30, 0, 0, 0)->addDays((int) floor((float) $v))->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }
        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $fmt) {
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
