<?php

namespace App\Services\Students;

use App\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Atomic Admission Number Generator.
 *
 * Prevents race conditions and duplicate admission numbers when multiple
 * clerks or admission desks operate concurrently.
 */
class AdmissionNumberGenerator
{
    public const DEFAULT_PREFIX = 'YISADM';

    /**
     * Preview the next candidate admission number without incrementing the sequence.
     */
    public function preview(?string $year = null, ?string $prefix = null): string
    {
        $prefix = $prefix ?: self::DEFAULT_PREFIX;
        $year = $year ?: date('Y');

        $row = DB::table('admission_sequences')
            ->where('prefix', $prefix)
            ->where('year', $year)
            ->first();

        $lastNumber = $row ? (int)$row->last_number : $this->findMaxExistingSuffix($prefix, $year);
        $candidateNumber = $lastNumber + 1;
        $candidate = $prefix . $year . str_pad((string)$candidateNumber, 4, '0', STR_PAD_LEFT);

        while (Student::withTrashed()->where('admission_no', $candidate)->exists()) {
            $candidateNumber++;
            $candidate = $prefix . $year . str_pad((string)$candidateNumber, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * Atomically claim and return the next admission number using pessimistic locking.
     */
    public function claimNext(?string $year = null, ?string $prefix = null): string
    {
        $prefix = $prefix ?: self::DEFAULT_PREFIX;
        $year = $year ?: date('Y');

        return DB::transaction(function () use ($prefix, $year) {
            DB::table('admission_sequences')->insertOrIgnore([
                'prefix' => $prefix,
                'year' => $year,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $row = DB::table('admission_sequences')
                ->where('prefix', $prefix)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            $currentNumber = (int)$row->last_number;
            if ($currentNumber === 0) {
                $currentNumber = $this->findMaxExistingSuffix($prefix, $year);
            }

            do {
                $currentNumber++;
                $candidate = $prefix . $year . str_pad((string)$currentNumber, 4, '0', STR_PAD_LEFT);
            } while (Student::withTrashed()->where('admission_no', $candidate)->exists());

            DB::table('admission_sequences')
                ->where('id', $row->id)
                ->update([
                    'last_number' => $currentNumber,
                    'updated_at' => now(),
                ]);

            return $candidate;
        });
    }

    /**
     * Synchronize the sequence if a manual admission number was assigned.
     */
    public function syncSequence(string $admissionNo, ?string $year = null, ?string $prefix = null): void
    {
        $prefix = $prefix ?: self::DEFAULT_PREFIX;
        $year = $year ?: date('Y');

        if (preg_match('/^' . preg_quote($prefix, '/') . preg_quote($year, '/') . '(\d+)$/', $admissionNo, $matches)) {
            $num = (int)$matches[1];
            DB::transaction(function () use ($prefix, $year, $num) {
                DB::table('admission_sequences')->insertOrIgnore([
                    'prefix' => $prefix,
                    'year' => $year,
                    'last_number' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $row = DB::table('admission_sequences')
                    ->where('prefix', $prefix)
                    ->where('year', $year)
                    ->lockForUpdate()
                    ->first();

                if ($row && $num > (int)$row->last_number) {
                    DB::table('admission_sequences')
                        ->where('id', $row->id)
                        ->update([
                            'last_number' => $num,
                            'updated_at' => now(),
                        ]);
                }
            });
        }
    }

    /**
     * Inspect existing students to locate the highest numeric suffix for this prefix and year.
     */
    private function findMaxExistingSuffix(string $prefix, string $year): int
    {
        $pattern = $prefix . $year . '%';
        $existing = Student::withTrashed()
            ->where('admission_no', 'like', $pattern)
            ->pluck('admission_no');

        $max = 0;
        foreach ($existing as $adm) {
            if (preg_match('/^' . preg_quote($prefix, '/') . preg_quote($year, '/') . '(\d+)$/', $adm, $m)) {
                $val = (int)$m[1];
                if ($val > $max) {
                    $max = $val;
                }
            }
        }

        if ($max === 0) {
            $max = Student::withTrashed()->count();
        }

        return $max;
    }
}
