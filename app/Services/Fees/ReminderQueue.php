<?php

namespace App\Services\Fees;

use App\Models\School;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Queues "fee due" reminders for parents.
 *
 * No WhatsApp/SMS provider is connected, so a reminder is only queued (status
 * "queued") and is never reported as sent. A student is not queued twice in
 * the same day.
 */
class ReminderQueue
{
    public function __construct(private LateFineCalculator $fines)
    {
    }

    /**
     * @param  Collection<int, Student>  $students  with guardian and feeAllocations.feeMaster loaded
     * @return array{queued: int, no_phone: int, already: int, nothing_due: int}
     */
    public function queue(Collection $students, ?int $userId): array
    {
        $result = ['queued' => 0, 'no_phone' => 0, 'already' => 0, 'nothing_due' => 0];
        $school = School::first()?->name ?? 'School';

        foreach ($students as $student) {
            $due = round($student->feeAllocations->sum(fn ($a) => $a->balance), 2);
            $fine = round($student->feeAllocations->sum(fn ($a) => $this->fines->due($a)), 2);
            $total = round($due + $fine, 2);
            if ($total <= 0) {
                $result['nothing_due']++;
                continue;
            }

            $phone = trim((string) ($student->guardian?->father_phone ?: $student->guardian?->mother_phone));
            if ($phone === '') {
                $result['no_phone']++;
                continue;
            }

            $today = DB::table('fee_reminders')->where('student_id', $student->id)->whereDate('created_at', now()->toDateString())->exists();
            if ($today) {
                $result['already']++;
                continue;
            }

            DB::table('fee_reminders')->insert([
                'student_id' => $student->id,
                'recipient_phone' => $phone,
                'channel' => 'whatsapp',
                'status' => 'queued',
                'amount_due' => $total,
                'message' => sprintf(
                    'Dear Parent, fees of Rs. %s are pending for %s %s (Adm. %s)%s. Please pay at the school office. - %s',
                    number_format($total, 2), $student->first_name, $student->last_name, $student->admission_no,
                    $fine > 0 ? ', including late fine of Rs. ' . number_format($fine, 2) : '', $school
                ),
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $result['queued']++;
        }

        return $result;
    }

    public static function summary(array $r): string
    {
        $parts = ["{$r['queued']} reminder(s) queued"];
        foreach (['no_phone' => 'no parent mobile number', 'already' => 'already queued today', 'nothing_due' => 'nothing due'] as $k => $label) {
            if ($r[$k]) {
                $parts[] = "{$r[$k]} skipped ({$label})";
            }
        }

        return implode(', ', $parts) . '. They will go out once a WhatsApp provider is connected; nothing has been sent.';
    }
}
