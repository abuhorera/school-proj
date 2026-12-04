<?php

namespace App\Services;

use App\Models\ClassSubject;
use App\Models\Section;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Resolves which classes, sections, and subjects a signed-in teacher owns for
 * marks entry (via class_subjects.teacher_id) and class-teacher duties
 * (via sections.in_charge_teacher_id).
 *
 * Unrestricted roles (SCHOOL_ADMIN, SUPERADMIN) always bypass scoping.
 */
class TeacherExamScope
{
    public function isScoped(?User $user): bool
    {
        return $user !== null && $user->isTeacher();
    }

    public function staffFor(?User $user): ?Staff
    {
        return $user?->staffProfile();
    }

    /** @return Collection<int, ClassSubject> */
    public function subjectAssignments(?User $user): Collection
    {
        $staff = $this->staffFor($user);
        if (!$staff) {
            return collect();
        }

        return ClassSubject::where('teacher_id', $staff->id)
            ->with(['schoolClass', 'section', 'subject'])
            ->get();
    }

    /** @return Collection<int, Section> */
    public function inChargeSections(?User $user): Collection
    {
        $staff = $this->staffFor($user);
        if (!$staff) {
            return collect();
        }

        return Section::where('in_charge_teacher_id', $staff->id)
            ->with('schoolClass')
            ->get();
    }

    /** @return list<int> */
    public function allowedClassIdsForMarks(?User $user): array
    {
        return $this->subjectAssignments($user)
            ->pluck('class_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /** @return list<int> */
    public function allowedSubjectIdsForMarks(?User $user, ?int $classId = null, ?int $sectionId = null): array
    {
        return $this->subjectAssignments($user)
            ->when($classId, fn ($c) => $c->where('class_id', $classId))
            ->when($sectionId, fn ($c) => $c->filter(fn ($row) => $row->section_id === null || (int) $row->section_id === $sectionId))
            ->pluck('subject_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Allowed section IDs for a teacher on (classId, optional subjectId).
     * Returns null when unrestricted (admin, or teacher assigned to class with section_id = null).
     *
     * @return list<int>|null
     */
    public function allowedSectionIdsForMarks(?User $user, int $classId, ?int $subjectId = null): ?array
    {
        if (!$this->isScoped($user)) {
            return null;
        }

        $rows = $this->subjectAssignments($user)
            ->where('class_id', $classId)
            ->when($subjectId, fn ($c) => $c->where('subject_id', $subjectId));

        if ($rows->isEmpty()) {
            return [];
        }

        if ($rows->contains(fn ($r) => $r->section_id === null)) {
            return null;
        }

        return $rows->pluck('section_id')
            ->filter()
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function canTeach(?User $user, int $classId, int $subjectId, ?int $sectionId = null): bool
    {
        if (!$this->isScoped($user)) {
            return true;
        }

        $rows = $this->subjectAssignments($user)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId);

        if ($rows->isEmpty()) {
            return false;
        }

        if ($sectionId === null || $rows->contains(fn ($r) => $r->section_id === null)) {
            return true;
        }

        return $rows->contains(fn ($r) => (int) $r->section_id === $sectionId);
    }

    /**
     * Allowed section IDs for a student's section check when saving marks.
     *
     * @return list<int>|null null = all sections in class allowed
     */
    public function allowedSectionsForSchedule(?User $user, int $classId, int $subjectId): ?array
    {
        return $this->allowedSectionIdsForMarks($user, $classId, $subjectId);
    }

    /** @return list<int> */
    public function allowedInChargeClassIds(?User $user): array
    {
        return $this->inChargeSections($user)
            ->pluck('class_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /** @return list<int>|null */
    public function allowedInChargeSectionIds(?User $user, ?int $classId = null): ?array
    {
        if (!$this->isScoped($user)) {
            return null;
        }

        return $this->inChargeSections($user)
            ->when($classId, fn ($c) => $c->where('class_id', $classId))
            ->pluck('id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function canManageAsClassTeacher(?User $user, int $classId, ?int $sectionId = null): bool
    {
        if (!$this->isScoped($user)) {
            return true;
        }

        $sections = $this->inChargeSections($user)->where('class_id', $classId);
        if ($sections->isEmpty()) {
            return false;
        }

        if ($sectionId === null) {
            return true;
        }

        return $sections->contains(fn ($s) => (int) $s->id === $sectionId);
    }

    /**
     * Classes visible to a teacher on the Marksheets directory (either Class Teacher
     * or Subject Teacher).
     *
     * @return list<int>
     */
    public function allowedMarksheetClassIds(?User $user): array
    {
        return collect($this->allowedClassIdsForMarks($user))
            ->merge($this->allowedInChargeClassIds($user))
            ->unique()
            ->values()
            ->all();
    }
}
