<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\School;
use App\Models\SchoolComplianceProfile;
use Carbon\Carbon;

/**
 * Generates standards-compliant A4 PDF documents (%PDF-1.4) for Annual Progress Reports
 * without external binary or package dependencies.
 */
class ReportCardPdfBuilder
{
    private const PAGE_WIDTH = 595.28;
    private const PAGE_HEIGHT = 841.89;

    /**
     * Build raw PDF binary for one or more report card payloads.
     *
     * @param  array<int, array<string, mixed>>  $cards
     */
    public function build(
        array $cards,
        ?School $school,
        ?SchoolComplianceProfile $compliance,
        $grades,
        ?Exam $exam = null,
        ?string $sessionName = null,
        bool $isCombined = false,
        float $t1Weight = 50.0,
        float $t2Weight = 50.0
    ): string {
        $streams = [];
        foreach ($cards as $card) {
            $streams[] = $this->renderCardPageStream(
                $card,
                $school,
                $compliance,
                $grades,
                $exam,
                $sessionName,
                $isCombined,
                $t1Weight,
                $t2Weight
            );
        }

        if (empty($streams)) {
            $streams[] = $this->emptyPageStream('No Progress Report Records Available');
        }

        return $this->compilePdf($streams);
    }

    private function renderCardPageStream(
        array $card,
        ?School $school,
        ?SchoolComplianceProfile $compliance,
        $grades,
        ?Exam $exam,
        ?string $sessionName,
        bool $isCombined,
        float $t1Weight,
        float $t2Weight
    ): string {
        $student = $card['student'];
        $cmds = [];

        $left = 24.0;
        $right = self::PAGE_WIDTH - 24.0;
        $width = $right - $left;

        // Outer card border
        $cmds[] = '0.9 w 0.12 0.16 0.23 RG';
        $cmds[] = $this->rectCmd($left - 4, 24, $width + 8, self::PAGE_HEIGHT - 48, false);

        // 1. School Header
        $y = self::PAGE_HEIGHT - 42;
        $cmds[] = $this->centerText($school?->name ?? 'School Name', self::PAGE_WIDTH / 2, $y, 13, true);
        $y -= 13;

        $accred = array_filter([
            $compliance?->board ? $compliance->board . ' Curriculum' : null,
            $compliance?->affiliation_no ? 'Affiliation No: ' . $compliance->affiliation_no : null,
            ($school?->code) ? 'School Code: ' . $school->code : null,
        ]);
        if (!empty($accred)) {
            $cmds[] = $this->centerText(implode(' | ', $accred), self::PAGE_WIDTH / 2, $y, 8, false, [0.25, 0.29, 0.36]);
            $y -= 11;
        }
        if ($school?->address) {
            $cmds[] = $this->centerText($this->truncate($school->address, 95), self::PAGE_WIDTH / 2, $y, 8, false, [0.25, 0.29, 0.36]);
            $y -= 11;
        }
        $contact = array_filter([
            $school?->phone ? 'Contact: ' . $school->phone : null,
            $school?->email ? 'Email: ' . $school->email : null,
            $school?->website ? 'Website: ' . $school->website : null,
        ]);
        if (!empty($contact)) {
            $cmds[] = $this->centerText(implode(' | ', $contact), self::PAGE_WIDTH / 2, $y, 7.5, false, [0.3, 0.35, 0.42]);
            $y -= 10;
        }

        // Divider under header
        $y -= 2;
        $cmds[] = '0.8 w 0.12 0.16 0.23 RG ' . $this->lineCmd($left, $y, $right, $y);
        $y -= 13;

        // 2. Title Banner
        $title = 'PROGRESS REPORT' . ($sessionName ? ' : ' . $sessionName : '')
            . ($isCombined ? ' (ANNUAL COMBINED)' : ($exam ? ' (' . $exam->name . ')' : ''));
        $cmds[] = $this->centerText($title, self::PAGE_WIDTH / 2, $y, 10, true);
        $y -= 12;

        $classLabel = trim(($student->latestEnrollment->schoolClass->name ?? '') . ' - ' . ($student->latestEnrollment->section->name ?? ''), ' -');
        $subBanner = 'Class: ' . ($classLabel !== '' ? $classLabel : '-') . ($sessionName ? '   |   Academic Session: ' . $sessionName : '');
        $cmds[] = $this->centerText($subBanner, self::PAGE_WIDTH / 2, $y, 8.5, false);
        $y -= 8;
        $cmds[] = '0.6 w 0.28 0.33 0.41 RG ' . $this->lineCmd($left, $y, $right, $y);

        // 3. Student Particulars
        $y -= 12;
        $dob = $student->date_of_birth ? Carbon::parse($student->date_of_birth)->format('d-m-Y') : '-';
        $col2X = $left + 315;
        $cmds[] = $this->textCmd('Name: ' . strtoupper($this->truncate($student->full_name, 36)), $left + 4, $y, 8.5, true);
        $cmds[] = $this->textCmd('Roll No: ' . ($student->roll_number ?? '-') . '    Student Id: ' . ($student->admission_number ?? '-'), $col2X, $y, 8.5, true);
        $y -= 12;
        $cmds[] = $this->textCmd("Father's Name: " . $this->truncate($student->guardian->father_name ?? '-', 36), $left + 4, $y, 8, false);
        $cmds[] = $this->textCmd('House: ' . ($student->house->name ?? '-'), $col2X, $y, 8, false);
        $y -= 12;
        $cmds[] = $this->textCmd('Date of Birth: ' . $dob, $left + 4, $y, 8, false);
        $resText = $card['overallResult'] ?? 'Not assessed';
        $cmds[] = $this->textCmd('Result: ' . $resText, $col2X, $y, 8, true);

        $y -= 10;

        // 4. Scholastic Table
        // Total width = 547.28 pt
        // Cols: Subject(122.28), T1: PT(28), NB(26), SEA(26), HY(42), Tot(33), T2: PT(28), NB(26), SEA(26), Ann(42), Tot(33), Ov: GT(75), Gr(40)
        $cols = [122.28, 28, 26, 26, 42, 33, 28, 26, 26, 42, 33, 75, 40];
        $rowH = 15.0;

        // Group header row
        $y -= $rowH;
        $cmds[] = '0.94 0.96 0.98 rg ' . $this->rectCmd($left, $y, $width, $rowH, true);
        $cmds[] = '0.5 w 0.3 0.35 0.42 RG ' . $this->rectCmd($left, $y, $width, $rowH, false);
        $wSub = $cols[0];
        $wT1 = $cols[1] + $cols[2] + $cols[3] + $cols[4] + $cols[5];
        $wT2 = $cols[6] + $cols[7] + $cols[8] + $cols[9] + $cols[10];
        $wOv = $cols[11] + $cols[12];
        $cmds[] = $this->lineCmd($left + $wSub, $y, $left + $wSub, $y + $rowH);
        $cmds[] = $this->lineCmd($left + $wSub + $wT1, $y, $left + $wSub + $wT1, $y + $rowH);
        $cmds[] = $this->lineCmd($left + $wSub + $wT1 + $wT2, $y, $left + $wSub + $wT1 + $wT2, $y + $rowH);

        $cmds[] = $this->textCmd('SCHOLASTIC AREA', $left + 4, $y + 4.5, 7.5, true);
        $cmds[] = $this->centerText('TERM 1', $left + $wSub + ($wT1 / 2), $y + 4.5, 7.5, true);
        $cmds[] = $this->centerText('TERM 2', $left + $wSub + $wT1 + ($wT2 / 2), $y + 4.5, 7.5, true);
        $ovTitle = ($isCombined && ($t1Weight != 50.0 || $t2Weight != 50.0))
            ? sprintf('OVERALL (%g%% / %g%%)', $t1Weight, $t2Weight)
            : 'OVERALL';
        $cmds[] = $this->centerText($ovTitle, $left + $wSub + $wT1 + $wT2 + ($wOv / 2), $y + 4.5, 7, true);

        // Subheader row
        $hdrH = 20.0;
        $y -= $hdrH;
        $cmds[] = '0.97 0.98 0.99 rg ' . $this->rectCmd($left, $y, $width, $hdrH, true);
        $cmds[] = '0.5 w 0.3 0.35 0.42 RG ' . $this->rectCmd($left, $y, $width, $hdrH, false);
        $labelsTop = ['Subject', 'PT', 'NB', 'SEA', 'Half Yr', 'Tot', 'PT', 'NB', 'SEA', 'Annual', 'Tot', 'Grand Tot', 'Grade'];
        $labelsBot = ['', '10', '5', '5', '80', '100', '10', '5', '5', '80', '100', '100', ''];
        $cx = $left;
        foreach ($cols as $idx => $cw) {
            if ($idx > 0) {
                $cmds[] = $this->lineCmd($cx, $y, $cx, $y + $hdrH);
            }
            if ($idx === 0) {
                $cmds[] = $this->textCmd($labelsTop[$idx], $cx + 4, $y + 7, 7, true);
            } else {
                $cmds[] = $this->centerText($labelsTop[$idx], $cx + ($cw / 2), $y + 11, 6.5, true);
                if ($labelsBot[$idx] !== '') {
                    $cmds[] = $this->centerText($labelsBot[$idx], $cx + ($cw / 2), $y + 3, 6, false, [0.3, 0.35, 0.42]);
                }
            }
            $cx += $cw;
        }

        // Subject data rows
        $subjectRows = $card['subjectRows']->take(11);
        if ($subjectRows->isEmpty()) {
            $y -= $rowH;
            $cmds[] = $this->rectCmd($left, $y, $width, $rowH, false);
            $cmds[] = $this->centerText('No marks recorded yet.', self::PAGE_WIDTH / 2, $y + 4.5, 7.5, false);
        } else {
            foreach ($subjectRows as $sr) {
                $y -= $rowH;
                $cmds[] = '0.5 w 0.35 0.4 0.48 RG ' . $this->rectCmd($left, $y, $width, $rowH, false);
                $t1 = $sr['t1'];
                $t2 = $sr['t2'];
                $vals = [
                    $this->truncate(strtoupper((string) $sr['subject']), 22),
                    $t1 ? $this->fmt($t1['periodic']) : '-',
                    $t1 ? $this->fmt($t1['notebook']) : '-',
                    $t1 ? $this->fmt($t1['sea']) : '-',
                    $t1 ? $this->fmt($t1['written']) : '-',
                    $t1 ? $this->fmt($t1['total']) : '-',
                    $t2 ? $this->fmt($t2['periodic']) : '-',
                    $t2 ? $this->fmt($t2['notebook']) : '-',
                    $t2 ? $this->fmt($t2['sea']) : '-',
                    $t2 ? $this->fmt($t2['written']) : '-',
                    $t2 ? $this->fmt($t2['total']) : '-',
                    $this->fmt($sr['grand_total']),
                    $sr['grade'] ?? '-',
                ];
                $cx = $left;
                foreach ($cols as $idx => $cw) {
                    if ($idx > 0) {
                        $cmds[] = $this->lineCmd($cx, $y, $cx, $y + $rowH);
                    }
                    $isBold = in_array($idx, [0, 5, 10, 11, 12], true);
                    if ($idx === 0) {
                        $cmds[] = $this->textCmd($vals[$idx], $cx + 4, $y + 4.5, 7, $isBold);
                    } else {
                        $cmds[] = $this->centerText($vals[$idx], $cx + ($cw / 2), $y + 4.5, 7, $isBold);
                    }
                    $cx += $cw;
                }
            }
        }

        // Grading scale legend
        $y -= 13;
        $cmds[] = $this->rectCmd($left, $y, $width, 13, false);
        $legend = $grades->isNotEmpty()
            ? $grades->sortByDesc('min_percentage')->map(fn ($g) => $this->fmt($g->min_percentage) . '%-' . $this->fmt($g->max_percentage) . '%=' . $g->name)->implode(', ')
            : '91%-100%=A1, 81%-90%=A2, 71%-80%=B1, 61%-70%=B2, 51%-60%=C1, 41%-50%=C2, 33%-40%=D, <=32%=E';
        $cmds[] = $this->centerText('8-Point Scale: ' . $this->truncate($legend, 102), self::PAGE_WIDTH / 2, $y + 3.5, 6.5, false, [0.25, 0.29, 0.36]);

        // Totals strip
        $y -= 16;
        $cmds[] = '0.94 0.96 0.98 rg ' . $this->rectCmd($left, $y, $width, 16, true);
        $cmds[] = '0.5 w 0.3 0.35 0.42 RG ' . $this->rectCmd($left, $y, $width, 16, false);
        $gtStr = ($card['totalMax'] ?? 0) > 0 ? $this->fmt($card['totalScored']) . '/' . $this->fmt($card['totalMax']) : '-';
        $pctStr = ($card['percentage'] ?? null) !== null ? $this->fmt($card['percentage']) . '%' : '-';
        $cmds[] = $this->textCmd('Grand Total: ' . $gtStr, $left + 8, $y + 5, 8, true);
        $cmds[] = $this->textCmd('Percentage: ' . $pctStr, $left + 175, $y + 5, 8, true);
        $cmds[] = $this->textCmd('Rank: ' . ($card['rank'] ?? '-'), $left + 320, $y + 5, 8, true);
        $cmds[] = $this->textCmd('Grade: ' . ($card['overallGrade'] ?? '-'), $left + 440, $y + 5, 8, true);

        // 5. Co-Scholastic & Discipline Side by Side (max 10 rows each)
        $y -= 12;
        $halfW = ($width - 10) / 2;
        $rightX = $left + $halfW + 10;
        $startSubY = $y;

        $drawSideTable = function (float $x, float $topY, string $title, $tableRows) use (&$cmds, $halfW): float {
            $curY = $topY - 14;
            $cmds[] = '0.94 0.96 0.98 rg ' . $this->rectCmd($x, $curY, $halfW, 14, true);
            $cmds[] = '0.5 w 0.3 0.35 0.42 RG ' . $this->rectCmd($x, $curY, $halfW, 14, false);
            $cmds[] = $this->centerText($title, $x + ($halfW / 2), $curY + 4, 7, true);

            $curY -= 12;
            $cmds[] = '0.97 0.98 0.99 rg ' . $this->rectCmd($x, $curY, $halfW, 12, true);
            $cmds[] = $this->rectCmd($x, $curY, $halfW, 12, false);
            $c1 = $halfW - 56;
            $cmds[] = $this->lineCmd($x + $c1, $curY, $x + $c1, $curY + 12);
            $cmds[] = $this->lineCmd($x + $c1 + 28, $curY, $x + $c1 + 28, $curY + 12);
            $cmds[] = $this->textCmd('Element / Activity', $x + 4, $curY + 3.5, 6.5, true);
            $cmds[] = $this->centerText('T1', $x + $c1 + 14, $curY + 3.5, 6.5, true);
            $cmds[] = $this->centerText('T2', $x + $c1 + 42, $curY + 3.5, 6.5, true);

            $items = $tableRows->take(10);
            if ($items->isEmpty()) {
                $curY -= 12;
                $cmds[] = $this->rectCmd($x, $curY, $halfW, 12, false);
                $cmds[] = $this->centerText('No records', $x + ($halfW / 2), $curY + 3.5, 6.5, false);
            } else {
                foreach ($items as $item) {
                    $curY -= 12;
                    $cmds[] = $this->rectCmd($x, $curY, $halfW, 12, false);
                    $cmds[] = $this->lineCmd($x + $c1, $curY, $x + $c1, $curY + 12);
                    $cmds[] = $this->lineCmd($x + $c1 + 28, $curY, $x + $c1 + 28, $curY + 12);
                    $cmds[] = $this->textCmd($this->truncate((string) $item['name'], 34), $x + 4, $curY + 3.5, 6.5, false);
                    $cmds[] = $this->centerText($item['t1'] ?? '-', $x + $c1 + 14, $curY + 3.5, 6.5, true);
                    $cmds[] = $this->centerText($item['t2'] ?? '-', $x + $c1 + 42, $curY + 3.5, 6.5, true);
                }
            }

            return $curY;
        };

        $yLeft = $drawSideTable($left, $startSubY, 'CO-SCHOLASTIC AREA (3-POINT SCALE)', $card['coScholasticRows']);
        $yRight = $drawSideTable($rightX, $startSubY, 'DISCIPLINE (3-POINT SCALE)', $card['disciplineRows']);
        $y = min($yLeft, $yRight) - 16;

        // 6. Attendance, Remarks & Promotion
        $attStr = $card['attendanceDisplay'] ?? 'Not recorded';
        $cmds[] = $this->textCmd('Attendance: ' . $attStr, $left + 4, $y, 8, true);
        $cmds[] = $this->textCmd('Remarks / Promotion: ' . ($card['promotionRemark'] ?? '-'), $col2X, $y, 8, true);

        $y -= 13;
        $remarkObj = $card['remark'] ?? null;
        $teacherNote = $remarkObj?->class_teacher_remarks ?? null;
        $principalNote = $remarkObj?->principal_remarks ?? null;
        if (!empty($teacherNote)) {
            $cmds[] = $this->textCmd('Class Teacher Remarks: ' . $this->truncate((string) $teacherNote, 82), $left + 4, $y, 7.5, false);
            $y -= 11;
        }
        if (!empty($principalNote)) {
            $cmds[] = $this->textCmd('Principal Remarks: ' . $this->truncate((string) $principalNote, 86), $left + 4, $y, 7.5, false);
            $y -= 11;
        }

        // 7. Footer Signatures
        $sigY = 58.0;
        $cmds[] = $this->textCmd('Date: ' . ($card['reportDate'] ?? '-'), $left + 4, $sigY, 8, true);
        $cmds[] = '0.6 w 0.25 0.29 0.36 RG ' . $this->lineCmd($left + 190, $sigY + 12, $left + 305, $sigY + 12);
        $cmds[] = $this->centerText('Class Teacher', $left + 247.5, $sigY, 8, true);

        $cmds[] = $this->lineCmd($right - 135, $sigY + 12, $right - 10, $sigY + 12);
        $cmds[] = $this->centerText('PRINCIPAL', $right - 72.5, $sigY, 8, true);
        if ($school?->name) {
            $cmds[] = $this->centerText($this->truncate($school->name, 26), $right - 72.5, $sigY - 10, 6.5, false);
        }

        return implode("\n", $cmds);
    }

    private function emptyPageStream(string $message): string
    {
        return implode("\n", [
            $this->centerText($message, self::PAGE_WIDTH / 2, self::PAGE_HEIGHT / 2, 12, true),
        ]);
    }

    private function fmt($val): string
    {
        if ($val === null || $val === '') {
            return '-';
        }
        if (is_numeric($val)) {
            return (string) (float) number_format((float) $val, 2, '.', '');
        }

        return (string) $val;
    }

    private function truncate(string $text, int $max): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if (mb_strlen($clean) <= $max) {
            return $clean;
        }

        return rtrim(mb_substr($clean, 0, max(1, $max - 3))) . '...';
    }

    private function sanitizePdfText(string $text): string
    {
        $text = str_replace(["—", "–", "•", "₹"], ['-', '-', '|', 'Rs.'], $text);
        if (function_exists('iconv')) {
            $conv = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
            if ($conv !== false) {
                $text = $conv;
            }
        }
        $text = preg_replace('/[^\x20-\x7E\xA0-\xFF]/', ' ', $text) ?? $text;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function textCmd(string $text, float $x, float $y, float $size = 9, bool $bold = false, array $rgb = [0.06, 0.09, 0.16]): string
    {
        $font = $bold ? 'F2' : 'F1';
        $safe = $this->sanitizePdfText($text);

        return sprintf(
            "BT /%s %.2F Tf %.2F %.2F %.2F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET",
            $font,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $safe
        );
    }

    private function centerText(string $text, float $centerX, float $y, float $size = 9, bool $bold = false, array $rgb = [0.06, 0.09, 0.16]): string
    {
        // Approximate Helvetica average glyph width ~ 0.50 * size (0.53 for bold)
        $safeLen = strlen($this->sanitizePdfText($text));
        $factor = $bold ? 0.52 : 0.48;
        $estW = $safeLen * $size * $factor;
        $x = max(26.0, $centerX - ($estW / 2));

        return $this->textCmd($text, $x, $y, $size, $bold, $rgb);
    }

    private function rectCmd(float $x, float $y, float $w, float $h, bool $fill): string
    {
        return sprintf('%.2F %.2F %.2F %.2F re %s', $x, $y, $w, $h, $fill ? 'f' : 'S');
    }

    private function lineCmd(float $x1, float $y1, float $x2, float $y2): string
    {
        return sprintf('%.2F %.2F m %.2F %.2F l S', $x1, $y1, $x2, $y2);
    }

    /**
     * Compile content streams into a valid %PDF-1.4 document with cross-reference table.
     *
     * @param  array<int, string>  $streams
     */
    private function compilePdf(array $streams): string
    {
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $pageIds = [];
        $nextId = 5;
        foreach ($streams as $stream) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageIds[] = $pageId;

            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>";
            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream";
        }

        $kids = implode(' ', array_map(fn ($id) => "{$id} 0 R", $pageIds));
        $objects[2] = "<< /Type /Pages /Count " . count($pageIds) . " /Kids [ {$kids} ] >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
