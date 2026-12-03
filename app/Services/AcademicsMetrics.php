<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TimeSlot;
use App\Models\Timetable;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every figure on the Academics dashboard, read from the database and scoped to one
 * academic session.
 *
 * The dashboard it replaces read the right tables but counted the wrong rows:
 *
 *  - Enrolment was unscoped. `SchoolClass::withCount('students')` runs through
 *    student_enrollments with no session filter, so a class showed the sum of every year
 *    it has ever taught (this database holds five sessions), and a student re-enrolled in
 *    the same class counted once per enrolment row. Every roster figure here filters on
 *    session_id and counts DISTINCT student_id.
 *  - The student KPI was `Student::count()`, which includes withdrawn and anonymised
 *    records. It now counts active students enrolled in the session, and
 *    studentsNotEnrolled() reports the ones with no enrolment instead of quietly folding
 *    them in.
 *  - "Today's schedule" fell back to any day's rows when today had none, labelling
 *    Tuesday's lessons as Monday's. todaySchedule() returns today or nothing.
 *  - Teacher workload counted class_subjects rows, so one subject taught to four sections
 *    read as "4 Subjects", and it listed non-teaching and former staff. It now counts
 *    DISTINCT subject_id for active staff who actually hold an assignment.
 *
 * Counting rule for class_subjects: a row is one (class, section, subject) mapping, which
 * is why anything about subjects counts DISTINCT subject_id and anything about teaching
 * load counts the rows themselves. The two are different questions and the old query
 * answered one with the other.
 *
 * Methods return 0 or an empty collection on an empty database, never a placeholder.
 */
class AcademicsMetrics
{
    private ?CarbonInterface $today = null;

    private ?int $sessionId = null;

    private bool $sessionResolved = false;

    /** Fixes "today" for the life of the instance, so one request cannot straddle midnight. */
    public function today(): CarbonInterface
    {
        return $this->today ??= Carbon::today();
    }

    /** Pins every figure to one session. Without this the current session is used. */
    public function forSession(?int $sessionId): static
    {
        $this->sessionId = $sessionId;
        $this->sessionResolved = true;

        return $this;
    }

    /** The session every roster figure is counted in, or null when none exists. */
    public function sessionId(): ?int
    {
        if (!$this->sessionResolved) {
            $this->sessionId = AcademicSession::currentId();
            $this->sessionResolved = true;
        }

        return $this->sessionId;
    }

    public function session(): ?AcademicSession
    {
        $id = $this->sessionId();

        return $id ? AcademicSession::find($id) : null;
    }

    // ------------------------------------------------------------------ structure

    public function totalClasses(): int
    {
        return SchoolClass::count();
    }

    public function totalSections(): int
    {
        return (int) DB::table('sections')->count();
    }

    public function totalSubjects(): int
    {
        return Subject::count();
    }

    /** Teaching periods only — a break is not a period anyone is taught in. */
    public function totalPeriods(): int
    {
        return TimeSlot::where('is_break', false)->count();
    }

    public function totalBreaks(): int
    {
        return TimeSlot::where('is_break', true)->count();
    }

    public function totalTimetableEntries(): int
    {
        return Timetable::count();
    }

    // ------------------------------------------------------------------ people

    /** Active students holding an enrolment in the session. */
    public function totalStudents(): int
    {
        $sessionId = $this->sessionId();

        if (!$sessionId) {
            return 0;
        }

        return (int) DB::table('student_enrollments')
            ->join('students', 'students.id', '=', 'student_enrollments.student_id')
            ->where('student_enrollments.session_id', $sessionId)
            ->whereNull('students.deleted_at')
            ->where('students.status', 'active')
            ->distinct()
            ->count('student_enrollments.student_id');
    }

    /**
     * Active students with no enrolment in the session.
     *
     * Surfaced rather than added to totalStudents(): a student with no enrolment belongs to
     * no class, so counting them in a roster figure makes the class totals fail to add up.
     */
    public function studentsNotEnrolled(): int
    {
        $sessionId = $this->sessionId();

        $query = Student::where('status', 'active');

        if ($sessionId) {
            $query->whereDoesntHave('enrollments', fn ($q) => $q->where('session_id', $sessionId));
        }

        return $query->count();
    }

    public function totalStaff(): int
    {
        return Staff::where('status', 'active')->count();
    }

    /** Active staff who hold at least one class-subject assignment. */
    public function teachingStaffCount(): int
    {
        return (int) DB::table('class_subjects')
            ->join('staff', 'staff.id', '=', 'class_subjects.teacher_id')
            ->where('staff.status', 'active')
            ->distinct()
            ->count('class_subjects.teacher_id');
    }

    // ------------------------------------------------------------------ classes

    /**
     * One row per class: its sections, coordinator, distinct subjects and the number of
     * active students enrolled in the session.
     *
     * The roster count comes from one grouped query keyed by class rather than
     * withCount('students'), which cannot be session-scoped and double-counts repeat
     * enrolments.
     *
     * @return Collection<int, SchoolClass>
     */
    public function classBreakdown(): Collection
    {
        $classes = SchoolClass::with(['sections' => fn ($q) => $q->orderBy('name'), 'coordinator'])
            ->orderByRaw('numeric_level is null, numeric_level')
            ->orderBy('name')
            ->get();

        $enrolled = $this->enrolledByClass();
        $subjects = $this->subjectCountByClass();

        foreach ($classes as $class) {
            $class->setAttribute('enrolled_count', (int) ($enrolled[$class->id] ?? 0));
            $class->setAttribute('subject_count', (int) ($subjects[$class->id] ?? 0));
        }

        return $classes;
    }

    /** Distinct active students enrolled in the session, keyed by class id. */
    public function enrolledByClass(): Collection
    {
        $sessionId = $this->sessionId();

        if (!$sessionId) {
            return collect();
        }

        return DB::table('student_enrollments')
            ->join('students', 'students.id', '=', 'student_enrollments.student_id')
            ->where('student_enrollments.session_id', $sessionId)
            ->whereNull('students.deleted_at')
            ->where('students.status', 'active')
            ->groupBy('student_enrollments.class_id')
            ->select(
                'student_enrollments.class_id',
                DB::raw('count(distinct student_enrollments.student_id) as total')
            )
            ->pluck('total', 'class_id');
    }

    /** Distinct subjects mapped to each class, keyed by class id. */
    public function subjectCountByClass(): Collection
    {
        return DB::table('class_subjects')
            ->groupBy('class_id')
            ->select('class_id', DB::raw('count(distinct subject_id) as total'))
            ->pluck('total', 'class_id');
    }

    // ------------------------------------------------------------------ timetable

    /** The weekday todaySchedule() reads, as stored in timetables.day_of_week. */
    public function todayName(): string
    {
        return $this->today()->format('l');
    }

    /**
     * Today's timetable rows, in period order. Empty when nothing is scheduled today —
     * the previous version fell back to other days and presented them as today's.
     *
     * @return Collection<int, Timetable>
     */
    public function todaySchedule(int $limit = 8): Collection
    {
        return Timetable::with(['schoolClass', 'section', 'subject', 'teacher', 'timeSlot'])
            ->where('timetables.day_of_week', $this->todayName())
            ->join('time_slots', 'time_slots.id', '=', 'timetables.time_slot_id')
            ->orderBy('time_slots.sort_order')
            ->orderBy('time_slots.start_time')
            ->select('timetables.*')
            ->limit($limit)
            ->get();
    }

    /**
     * Teaching load per teacher, heaviest first: distinct subjects, class-subject
     * assignments and scheduled periods a week. Only active staff who hold an assignment
     * appear.
     *
     * @return Collection<int, object>
     */
    public function teacherWorkload(int $limit = 6): Collection
    {
        $periods = DB::table('timetables')
            ->whereNotNull('teacher_id')
            ->groupBy('teacher_id')
            ->select('teacher_id', DB::raw('count(*) as total'))
            ->pluck('total', 'teacher_id');

        return DB::table('class_subjects')
            ->join('staff', 'staff.id', '=', 'class_subjects.teacher_id')
            ->where('staff.status', 'active')
            ->select(
                'staff.id',
                'staff.first_name',
                'staff.last_name',
                'staff.designation',
                DB::raw('count(distinct class_subjects.subject_id) as subjects_count'),
                DB::raw('count(*) as assignments_count')
            )
            ->groupBy('staff.id', 'staff.first_name', 'staff.last_name', 'staff.designation')
            ->orderByDesc('assignments_count')
            ->orderBy('staff.first_name')
            ->limit($limit)
            ->get()
            ->each(function ($row) use ($periods) {
                $row->periods_count = (int) ($periods[$row->id] ?? 0);
            });
    }

    // ------------------------------------------------------------------ setup gaps

    /**
     * Things the academic setup is missing, each a count of real rows. Only non-zero
     * entries are returned, so a complete setup shows nothing rather than a row of noughts.
     *
     * @return list<array{label: string, count: int, route: string}>
     */
    public function setupGaps(): array
    {
        $gaps = [
            [
                'label' => 'Classes with no section',
                'count' => SchoolClass::doesntHave('sections')->count(),
                'route' => 'academics.sections',
            ],
            [
                'label' => 'Sections with no class teacher',
                'count' => (int) DB::table('sections')->whereNull('in_charge_teacher_id')->count(),
                'route' => 'academics.assign-class-teacher',
            ],
            [
                'label' => 'Subject mappings with no teacher',
                'count' => (int) DB::table('class_subjects')->whereNull('teacher_id')->count(),
                'route' => 'academics.assign-class-teacher',
            ],
            [
                'label' => 'Students not enrolled this session',
                'count' => $this->studentsNotEnrolled(),
                'route' => 'students.index',
            ],
            [
                'label' => 'Classes with no timetable',
                'count' => SchoolClass::doesntHave('timetables')->count(),
                'route' => 'academics.timetable',
            ],
        ];

        return array_values(array_filter($gaps, fn ($gap) => $gap['count'] > 0));
    }
}
