<?php

namespace App\Services\Fees;

use App\Models\Section;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Finding the student at the Collect Fees counter.
 *
 * One rule runs through every way of finding a student: when a class and/or section is chosen,
 * only students of that class / section are found. A student outside the chosen scope is never
 * loaded, listed or suggested; the counter says so instead.
 *
 *  - Opening a student by admission number or id (links from other pages) loads that student;
 *    if a class / section is chosen they must belong to it.
 *  - Typing in the search box finds students by admission number or name, inside the scope.
 *    An exact admission number, or a single match, opens the student; several matches are listed.
 *  - Choosing only a class / section lists its active students (optionally only those who owe).
 */
class CounterStudentFinder
{
    public const PER_PAGE = 50;

    /**
     * @param  array{class_id?: mixed, section_id?: mixed, search?: mixed, admission_no?: mixed, student_id?: mixed, due_only?: mixed}  $in
     * @return array{state: 'prompt'|'selected'|'list'|'empty'|'outside', student_id: ?int, list: ?LengthAwarePaginator,
     *               message: ?string, scope: ?string, class_id: ?int, section_id: ?int, notes: list<string>}
     */
    public function resolve(array $in): array
    {
        [$classId, $sectionId, $notes] = $this->normaliseScope($in['class_id'] ?? null, $in['section_id'] ?? null);
        $scope = $this->scopeLabel($classId, $sectionId);
        $hasScope = $classId || $sectionId;
        $dueOnly = filter_var($in['due_only'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $result = fn (string $state, array $extra = []) => array_merge([
            'state' => $state, 'student_id' => null, 'list' => null, 'message' => null,
            'scope' => $scope, 'class_id' => $classId, 'section_id' => $sectionId, 'notes' => $notes,
        ], $extra);

        // 1. A link to one student (from the due list, a receipt, the statement…).
        $admission = trim((string) ($in['admission_no'] ?? ''));
        $id = isset($in['student_id']) && is_numeric($in['student_id']) ? (int) $in['student_id'] : null;
        if ($admission !== '' || $id) {
            $student = $admission !== '' ? $this->byAdmission($admission) : Student::find($id);
            if (!$student) {
                return $result('empty', ['message' => $admission !== '' ? "No student has the admission number {$admission}." : 'That student does not exist.']);
            }
            if ($hasScope && !$this->scoped($classId, $sectionId)->whereKey($student->id)->exists()) {
                return $result('outside', ['message' => sprintf('%s (%s) is not in %s. Clear the class / section filter to open this student.', $this->name($student), $student->admission_no, $scope)]);
            }

            return $result('selected', ['student_id' => $student->id]);
        }

        // 2. Typed search, inside the chosen class / section.
        $search = trim((string) ($in['search'] ?? ''));
        if ($search !== '') {
            $exact = $this->scoped($classId, $sectionId)->whereRaw('LOWER(admission_no) = ?', [mb_strtolower($search)])->first();
            if ($exact) {
                return $result('selected', ['student_id' => $exact->id]); // exact admission number; a leaver paying old dues is fine
            }

            $query = $this->matching($this->scoped($classId, $sectionId)->where('status', 'active'), $search);
            if ($dueOnly) {
                $query->whereHas('feeAllocations', fn ($q) => $q->whereIn('status', StudentFeeAllocation::OUTSTANDING));
            }

            $total = (clone $query)->count();
            if ($total === 0) {
                return $result('empty', ['message' => 'No active student ' . ($hasScope ? "in {$scope} " : '') . "matches “{$search}”."]);
            }
            if ($total === 1) {
                return $result('selected', ['student_id' => (clone $query)->value('id')]);
            }

            return $result('list', ['list' => $this->page($query)]);
        }

        // 3. Class / section only: everyone in it.
        if ($hasScope) {
            $query = $this->scoped($classId, $sectionId)->where('status', 'active');
            if ($dueOnly) {
                $query->whereHas('feeAllocations', fn ($q) => $q->whereIn('status', StudentFeeAllocation::OUTSTANDING));
            }
            $list = $this->page($query);
            if ($list->total() === 0) {
                return $result('empty', ['message' => ($dueOnly ? 'No active student owes fees in ' : 'There are no active students in ') . "{$scope}."]);
            }

            return $result('list', ['list' => $list]);
        }

        return $result('prompt');
    }

    /** Active students of the chosen class / section (everyone when none is chosen), a page at a time. */
    public function activeList(mixed $class = null, mixed $section = null, bool $dueOnly = false): LengthAwarePaginator
    {
        [$classId, $sectionId] = $this->normaliseScope($class, $section);
        $query = $this->scoped($classId, $sectionId)->where('status', 'active');
        if ($dueOnly) {
            $query->whereHas('feeAllocations', fn ($q) => $q->whereIn('status', StudentFeeAllocation::OUTSTANDING));
        }

        return $this->page($query);
    }

    /** Active students of the chosen class / section for typeahead suggestions. */
    public function suggest(string $term, ?int $classId, ?int $sectionId, int $limit = 15): Collection
    {
        $term = trim($term);
        if (mb_strlen($term) < 2) {
            return collect();
        }
        [$classId, $sectionId] = $this->normaliseScope($classId, $sectionId);

        return $this->matching($this->scoped($classId, $sectionId)->where('status', 'active'), $term)
            ->with('latestEnrollment.schoolClass', 'latestEnrollment.section')->orderBy('first_name')->limit($limit)->get();
    }

    /** Sections to offer in the filter: those of the chosen class, else all of them labelled by class. */
    public function sectionsFor(?int $classId): Collection
    {
        return Section::with('schoolClass')->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->orderBy('class_id')->orderBy('name')->get()
            ->map(fn ($s) => (object) ['id' => $s->id, 'label' => $classId ? $s->name : trim(($s->schoolClass?->name ?? '') . ' – ' . $s->name, ' –')]);
    }

    // ------------------------------------------------------------------ helpers

    /** Students (any status) whose latest enrolment is in the class / section. */
    private function scoped(?int $classId, ?int $sectionId): Builder
    {
        return Student::query()
            ->when($classId, fn ($q) => $q->whereHas('latestEnrollment', fn ($e) => $e->where('class_id', $classId)))
            ->when($sectionId, fn ($q) => $q->whereHas('latestEnrollment', fn ($e) => $e->where('section_id', $sectionId)));
    }

    /** Every word typed must appear in the first name, last name or admission number ("asha ver" finds Asha Verma). */
    private function matching(Builder $query, string $term): Builder
    {
        foreach (preg_split('/\s+/', trim($term)) as $word) {
            $like = '%' . addcslashes($word, '%_\\') . '%';
            $query->where(fn ($q) => $q->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('admission_no', 'like', $like));
        }

        return $query;
    }

    private function page(Builder $query): LengthAwarePaginator
    {
        return $query->with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'feeAllocations'])
            ->orderBy('first_name')->orderBy('id')->paginate(self::PER_PAGE)->withQueryString();
    }

    /** @return array{0: ?int, 1: ?int, 2: list<string>} */
    private function normaliseScope($class, $section): array
    {
        $classId = is_numeric($class) && (int) $class > 0 ? (int) $class : null;
        $sectionId = is_numeric($section) && (int) $section > 0 ? (int) $section : null;
        $notes = [];

        if ($classId && !SchoolClass::whereKey($classId)->exists()) {
            $classId = null;
            $notes[] = 'That class does not exist, so the class filter was ignored.';
        }
        if ($sectionId) {
            $sec = Section::find($sectionId);
            if (!$sec) {
                $sectionId = null;
                $notes[] = 'That section does not exist, so the section filter was ignored.';
            } elseif ($classId && (int) $sec->class_id !== $classId) {
                $sectionId = null;
                $notes[] = 'That section is not in the chosen class, so the section filter was ignored.';
            } elseif (!$classId) {
                $classId = (int) $sec->class_id; // a section belongs to exactly one class
            }
        }

        return [$classId, $sectionId, $notes];
    }

    private function scopeLabel(?int $classId, ?int $sectionId): ?string
    {
        if (!$classId && !$sectionId) {
            return null;
        }
        $class = $classId ? SchoolClass::whereKey($classId)->value('name') : null;
        $section = $sectionId ? Section::whereKey($sectionId)->value('name') : null;

        return trim(($class ?? 'the chosen class') . ($section ? " – section {$section}" : ''));
    }

    private function byAdmission(string $admission): ?Student
    {
        return Student::whereRaw('LOWER(admission_no) = ?', [mb_strtolower($admission)])->first();
    }

    private function name(Student $s): string
    {
        return trim($s->first_name . ' ' . $s->last_name);
    }
}
