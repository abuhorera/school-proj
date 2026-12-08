<?php

namespace App\Support;

/**
 * What an ID card may print, and where each line comes from.
 *
 * The print view used to carry one hardcoded block of six rows for every design, so the
 * eight seeded templates differed only in background colour and size: `fields_json` was
 * stored and never read. Worse, each row ended in a fallback literal — a card for a
 * student with no guardian record printed "Parent / Guardian" as the father's name and
 * "9876543210" as the emergency contact, and a staff card printed blood group "B+"
 * although `staff` has no blood_group column at all. A printed identity card carrying an
 * invented emergency number or blood group is worse than one carrying neither.
 *
 * So: every field is declared here with the single place its value comes from, a value
 * that is absent yields no row, and a field the schema cannot answer at all is reported
 * to the user as unprintable instead of being filled in.
 */
final class IdCard
{
    /** Which card types a field belongs to. */
    public const BOTH = 'both';
    public const STUDENT = 'Student';
    public const STAFF = 'Staff';

    /**
     * Template field label => how to render it.
     *
     * kind:  'photo' | 'name' | 'subtitle' | 'row' | 'barcode' | 'signature' | 'none'
     * for:   which card type the field applies to
     * source: the column or relation the value is read from, for the Designs tab
     */
    public const FIELDS = [
        'Photo' => ['kind' => 'photo', 'for' => self::BOTH, 'source' => 'students.photo'],

        'Name' => ['kind' => 'name', 'for' => self::BOTH, 'source' => 'first_name + last_name'],
        'Student Name' => ['kind' => 'name', 'for' => self::STUDENT, 'source' => 'students.first_name + last_name'],
        'Staff Name' => ['kind' => 'name', 'for' => self::STAFF, 'source' => 'staff.first_name + last_name'],

        'Class & Section' => ['kind' => 'subtitle', 'for' => self::STUDENT, 'source' => 'student_enrollments → classes, sections'],
        'Role/Class' => ['kind' => 'subtitle', 'for' => self::BOTH, 'source' => 'enrolment, or staff.designation'],

        'Admission No' => ['kind' => 'row', 'label' => 'Admission No', 'for' => self::STUDENT, 'source' => 'students.admission_no', 'mono' => true],
        'ID No' => ['kind' => 'row', 'label' => 'ID No', 'for' => self::BOTH, 'source' => 'students.admission_no / staff.employee_id', 'mono' => true],
        'Roll No' => ['kind' => 'row', 'label' => 'Roll No', 'for' => self::STUDENT, 'source' => 'students.roll_no'],
        'DOB' => ['kind' => 'row', 'label' => 'Date of Birth', 'for' => self::BOTH, 'source' => 'students.dob / staff.dob'],
        'Blood Group' => ['kind' => 'row', 'label' => 'Blood Group', 'for' => self::BOTH, 'source' => 'students.blood_group', 'accent' => true],
        'Father Name' => ['kind' => 'row', 'label' => "Father's Name", 'for' => self::STUDENT, 'source' => 'guardians.father_name'],
        'Parent Phone' => ['kind' => 'row', 'label' => 'Parent Phone', 'for' => self::STUDENT, 'source' => 'guardians.father_phone / mother_phone', 'mono' => true],
        'Emergency Contact' => ['kind' => 'row', 'label' => 'Emergency', 'for' => self::STUDENT, 'source' => 'guardians.emergency_contact_phone / emergency_contact', 'mono' => true],
        'Address' => ['kind' => 'row', 'label' => 'Address', 'for' => self::STUDENT, 'source' => 'students.current_address'],
        'Phone' => ['kind' => 'row', 'label' => 'Phone', 'for' => self::BOTH, 'source' => 'students.student_phone / staff.phone', 'mono' => true],
        'Valid Upto' => ['kind' => 'row', 'label' => 'Valid Upto', 'for' => self::BOTH, 'source' => 'academic_sessions.end_date (current session)'],
        'RFID Chip UID' => ['kind' => 'row', 'label' => 'RFID UID', 'for' => self::STUDENT, 'source' => 'canteen_wallets.card_uid', 'mono' => true],

        'Employee Code' => ['kind' => 'row', 'label' => 'Employee Code', 'for' => self::STAFF, 'source' => 'staff.employee_id', 'mono' => true],
        'Staff ID' => ['kind' => 'row', 'label' => 'Staff ID', 'for' => self::STAFF, 'source' => 'staff.employee_id', 'mono' => true],
        'Department' => ['kind' => 'row', 'label' => 'Department', 'for' => self::STAFF, 'source' => 'staff.department'],
        'Designation' => ['kind' => 'row', 'label' => 'Designation', 'for' => self::STAFF, 'source' => 'staff.designation'],
        'Joining Date' => ['kind' => 'row', 'label' => 'Joining Date', 'for' => self::STAFF, 'source' => 'staff.joining_date'],
        'Emergency Phone' => ['kind' => 'row', 'label' => 'Emergency', 'for' => self::STAFF, 'source' => 'staff.phone', 'mono' => true],
        'Qualification' => ['kind' => 'row', 'label' => 'Qualification', 'for' => self::STAFF, 'source' => 'staff.qualification'],

        'Barcode' => ['kind' => 'barcode', 'for' => self::BOTH, 'source' => 'admission_no / employee_id, Code 39'],
        // A QR code needs a real encoder and this project carries no QR library, so a
        // design asking for one gets the same scannable Code 39 barcode rather than the
        // decorative QR glyph the old card drew, which encoded nothing.
        'QR Code' => ['kind' => 'barcode', 'for' => self::BOTH, 'source' => 'admission_no / employee_id, Code 39'],

        'Authorized Signature' => ['kind' => 'signature', 'for' => self::BOTH, 'source' => 'fixed caption'],

        // Declared by a seeded template, answerable by nothing in the schema. Named here
        // so the Designs tab can say the design asks for a field the card cannot print,
        // instead of the card quietly inventing one.
        'Library Code' => ['kind' => 'none', 'for' => self::STUDENT, 'source' => null],
    ];

    /** The rows a design falls back to when its fields_json is empty or unreadable. */
    public const DEFAULT_STUDENT_FIELDS = [
        'Photo', 'Student Name', 'Class & Section',
        'Admission No', 'Roll No', 'Blood Group', 'Father Name', 'Emergency Contact',
        'Barcode',
    ];

    public const DEFAULT_STAFF_FIELDS = [
        'Photo', 'Staff Name', 'Designation',
        'Employee Code', 'Department', 'Joining Date', 'Phone',
        'Barcode',
    ];

    /**
     * The field list a template asks for, keeping only labels this class knows.
     *
     * @param object|null $template a row of id_card_templates
     */
    public static function fieldsFor(?object $template, string $type): array
    {
        $default = $type === self::STAFF ? self::DEFAULT_STAFF_FIELDS : self::DEFAULT_STUDENT_FIELDS;

        $raw = $template->fields_json ?? null;
        if (!$raw) {
            return $default;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || $decoded === []) {
            return $default;
        }

        $known = array_values(array_filter(
            array_map(fn ($f) => is_string($f) ? trim($f) : null, $decoded),
            fn ($f) => $f !== null && isset(self::FIELDS[$f]) && self::FIELDS[$f]['kind'] !== 'none'
                && in_array(self::FIELDS[$f]['for'], [self::BOTH, $type], true)
        ));

        return $known === [] ? $default : array_values(array_unique($known));
    }

    /** Labels a template asks for that nothing can fill — reported, never invented. */
    public static function unprintableFields(?object $template, string $type): array
    {
        $raw = $template->fields_json ?? null;
        $decoded = $raw ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(fn ($f) => is_string($f) ? trim($f) : null, $decoded),
            function ($f) use ($type) {
                if ($f === null || $f === '') {
                    return false;
                }
                if (!isset(self::FIELDS[$f])) {
                    return true;
                }

                return self::FIELDS[$f]['kind'] === 'none'
                    || !in_array(self::FIELDS[$f]['for'], [self::BOTH, $type], true);
            }
        )));
    }

    // ── Code 39 ───────────────────────────────────────────────────────────────
    //
    // The card's "barcode" used to be a Font Awesome glyph next to the admission number:
    // a picture of a barcode that no scanner can read, printed on a pass whose whole
    // purpose at a gate or a library desk is to be scanned. Code 39 needs no checksum and
    // no library — nine alternating bars and spaces per character, three of them wide —
    // so the card can carry a real one drawn as plain elements that survive printing.

    /** Character => nine elements, bar/space alternating from a bar. 'w' is wide, 'n' narrow. */
    private const CODE39 = [
        '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn',
        '4' => 'nnnwwnnnw', '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw',
        '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn',
        'A' => 'wnnnnwnnw', 'B' => 'nnwnnwnnw', 'C' => 'wnwnnwnnn', 'D' => 'nnnnwwnnw',
        'E' => 'wnnnwwnnn', 'F' => 'nnwnwwnnn', 'G' => 'nnnnnwwnw', 'H' => 'wnnnnwwnn',
        'I' => 'nnwnnwwnn', 'J' => 'nnnnwwwnn', 'K' => 'wnnnnnnww', 'L' => 'nnwnnnnww',
        'M' => 'wnwnnnnwn', 'N' => 'nnnnwnnww', 'O' => 'wnnnwnnwn', 'P' => 'nnwnwnnwn',
        'Q' => 'nnnnnnwww', 'R' => 'wnnnnnwwn', 'S' => 'nnwnnnwwn', 'T' => 'nnnnwnwwn',
        'U' => 'wwnnnnnnw', 'V' => 'nwwnnnnnw', 'W' => 'wwwnnnnnn', 'X' => 'nwnnwnnnw',
        'Y' => 'wwnnwnnnn', 'Z' => 'nwwnwnnnn',
        '-' => 'nwnnnnwnw', '.' => 'wwnnnnwnn', ' ' => 'nwwnnnwnn',
        '$' => 'nwnwnwnnn', '/' => 'nwnwnnnwn', '+' => 'nwnnnwnwn', '%' => 'nnnwnwnwn',
        '*' => 'nwnnwnwnn',
    ];

    /** Characters Code 39 cannot carry are dropped, so the printed bars always match the text. */
    public static function barcodeText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = preg_replace('/[^0-9A-Z\-. $\/+%]/', '', strtoupper(trim($value)));

        return ($clean === null || $clean === '') ? null : $clean;
    }

    /**
     * Code 39 as a flat list of bars to draw.
     *
     * @return array{bars: array<int, array{dark: bool, units: int}>, units: int, text: string}|null
     *         `units` is the total width in narrow-element units, so the caller can size
     *         each bar as a percentage and the barcode scales with the card.
     */
    public static function code39(?string $value, int $wideRatio = 3): ?array
    {
        $text = self::barcodeText($value);
        if ($text === null) {
            return null;
        }

        $bars = [];
        $total = 0;
        $chars = str_split('*' . $text . '*');

        foreach ($chars as $i => $char) {
            $pattern = self::CODE39[$char] ?? null;
            if ($pattern === null) {
                continue;
            }

            foreach (str_split($pattern) as $pos => $element) {
                $units = $element === 'w' ? $wideRatio : 1;
                $bars[] = ['dark' => $pos % 2 === 0, 'units' => $units];
                $total += $units;
            }

            // Inter-character gap: one narrow space, required between characters.
            if ($i < count($chars) - 1) {
                $bars[] = ['dark' => false, 'units' => 1];
                $total += 1;
            }
        }

        if ($bars === [] || $total === 0) {
            return null;
        }

        return ['bars' => $bars, 'units' => $total, 'text' => $text];
    }

    /**
     * Pick '#0f172a' or '#ffffff' for legible text on top of a template band colour.
     */
    public static function contrastText(?string $hex, string $fallbackBg = '#1e40af'): string
    {
        [$r, $g, $b] = self::parseHexRgb($hex, $fallbackBg);
        $lum = self::relativeLuminance($r, $g, $b);

        return $lum > 0.25 ? '#0f172a' : '#ffffff';
    }

    /**
     * Ensure an accent colour used for text on a white card body meets >= 4.5:1 contrast.
     * Darkens bright colours proportionally while keeping the hue intact.
     */
    public static function readableOnWhite(?string $hex, string $fallback = '#1e40af'): string
    {
        [$r, $g, $b] = self::parseHexRgb($hex, $fallback);
        if (self::relativeLuminance($r, $g, $b) <= 0.183) {
            return sprintf('#%02x%02x%02x', $r, $g, $b);
        }

        // Binary-search a scale factor k in [0, 1] that darkens RGB until L <= 0.18.
        $lo = 0.0;
        $hi = 1.0;
        for ($i = 0; $i < 16; $i++) {
            $mid = ($lo + $hi) / 2;
            $lum = self::relativeLuminance((int) round($r * $mid), (int) round($g * $mid), (int) round($b * $mid));
            if ($lum <= 0.18) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }

        return sprintf('#%02x%02x%02x', (int) round($r * $lo), (int) round($g * $lo), (int) round($b * $lo));
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function parseHexRgb(?string $hex, string $fallback = '#1e40af'): array
    {
        $raw = ltrim(trim((string) ($hex ?: $fallback)), '#');
        if (strlen($raw) === 3 && ctype_xdigit($raw)) {
            $raw = $raw[0] . $raw[0] . $raw[1] . $raw[1] . $raw[2] . $raw[2];
        }
        if (strlen($raw) !== 6 || !ctype_xdigit($raw)) {
            $raw = ltrim($fallback, '#');
        }

        return [
            hexdec(substr($raw, 0, 2)),
            hexdec(substr($raw, 2, 2)),
            hexdec(substr($raw, 4, 2)),
        ];
    }

    private static function relativeLuminance(int $r, int $g, int $b): float
    {
        $lin = static function (int $v): float {
            $c = $v / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
    }
}
