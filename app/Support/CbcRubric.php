<?php

namespace App\Support;

/**
 * The CBC achievement rubric: the four levels, and nothing else.
 *
 * It lived in three places that disagreed. The migration's column comment and the
 * report-card legend listed EE/ME/AE/BE; the assessment form built radios from a
 * literal array; the reports page counted ['EE','ME'] as mastery in the controller;
 * and `saveEvaluations` validated the level not at all, so a crafted POST stored any
 * string it liked and every one of those screens then fell through to its default
 * styling. One list, used by the validator, the form and the report card.
 *
 * There is deliberately no fifth "not assessed" level. An outcome nobody has judged
 * has no row, or a row with a null level — a state, not a grade.
 */
final class CbcRubric
{
    /** Level code => [short label, full label, Tailwind colour stem]. */
    public const LEVELS = [
        'EE' => ['Exceeding', 'Exceeding Expectations', 'emerald'],
        'ME' => ['Meeting', 'Meeting Expectations', 'blue'],
        'AE' => ['Approaching', 'Approaching Expectations', 'amber'],
        'BE' => ['Below', 'Below Expectations', 'rose'],
    ];

    /**
     * The levels that count as having mastered an outcome, for the mastery rate.
     *
     * Exceeding and Meeting only: Approaching is explicitly not there yet.
     */
    public const MASTERY = ['EE', 'ME'];

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::LEVELS);
    }

    public static function isValid(?string $code): bool
    {
        return $code !== null && array_key_exists($code, self::LEVELS);
    }

    /** The full label, or null when the level is absent or not one of the four. */
    public static function label(?string $code): ?string
    {
        return self::LEVELS[$code][1] ?? null;
    }

    public static function colour(?string $code): string
    {
        return self::LEVELS[$code][2] ?? 'slate';
    }

    /** `in:EE,ME,AE,BE` for a validation rule. */
    public static function rule(): string
    {
        return 'in:' . implode(',', self::codes());
    }
}
