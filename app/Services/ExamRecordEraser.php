<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Models\ExamType;
use App\Models\UploadedMarksheet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Deleting records out of the Offline Examinations module.
 *
 * The module's delete buttons were doing a single-table delete each, and the data under an
 * exam is spread over six tables, four of which declare no foreign key at all:
 *
 *   exam_schedules        FK exam_id -> exams            ON DELETE CASCADE
 *   exam_marks            FK exam_schedule_id -> …       ON DELETE CASCADE
 *   cocurricular_grades   exam_id, NO foreign key
 *   student_exam_remarks  exam_id, NO foreign key
 *   uploaded_marksheets   exam_id, NO foreign key, plus a file on the public disk
 *   osm_sessions          exam_id, NO foreign key, plus scanned papers/scores/annotations
 *
 * So `$exam->schedules()->delete(); $exam->delete();` left the cocurricular grades, the
 * class-teacher and principal remarks, the uploaded marksheet rows and the OMR evaluation
 * session all pointing at an exam id that no longer existed. Nothing complained: SQLite
 * only enforces the two relationships it was told about. The marksheet and report-card
 * screens then read those rows back through `->exam` relations that resolve to null.
 *
 * This deletes what belongs to the exam, detaches what belongs to the student, and refuses
 * the delete outright when something it must not touch still points at the exam.
 *
 *   DELETED   the schedules, the marks, the cocurricular grades and the exam remarks.
 *             Each of those rows is a score or a comment FOR that exam and means nothing
 *             without it.
 *
 *   DETACHED  uploaded_marksheets. A row there is a document the school uploaded about one
 *             child — an external board marksheet, a transfer certificate result page —
 *             and exam_id is nullable because it is only a filing label. Deleting a child's
 *             document, and the PDF with it, because an exam record was removed destroys
 *             something nobody asked to delete, so the label is cleared and the document
 *             stays in the Uploaded Marksheets list.
 *
 *   BLOCKED   osm_sessions. An OMR session holds the scanned answer sheets (osm_papers,
 *             with their files), the per-question scores, the moderation decisions and the
 *             annotations each evaluator left. That is evaluation evidence, it cascades
 *             from the session rather than from the exam, and none of it should disappear
 *             as a side effect of pressing Delete on the exam. The delete stops and says
 *             what has to be detached first.
 */
class ExamRecordEraser
{
    /**
     * Tables whose rows are scores or comments FOR one exam, keyed by their exam column.
     * exam_schedules is deleted separately and takes exam_marks with it through the one
     * cascade the schema does declare.
     */
    private const OWNED_BY_EXAM = [
        'cocurricular_grades' => 'exam_id',
        'student_exam_remarks' => 'exam_id',
    ];

    /**
     * What still uses this exam and must not be deleted with it, as readable reasons.
     *
     * @return list<string>
     */
    public function examBlockers(Exam $exam): array
    {
        $blockers = [];

        if (Schema::hasTable('osm_sessions')) {
            $sessionIds = DB::table('osm_sessions')->where('exam_id', $exam->id)->pluck('id');

            if ($sessionIds->isNotEmpty()) {
                $papers = Schema::hasTable('osm_papers')
                    ? DB::table('osm_papers')->whereIn('osm_session_id', $sessionIds)->count()
                    : 0;

                $blockers[] = sprintf(
                    '%d OMR evaluation session(s) holding %d scanned answer sheet(s)',
                    $sessionIds->count(),
                    $papers
                );
            }
        }

        return $blockers;
    }

    /**
     * Deletes the exam and everything filed under it.
     *
     * @return array{schedules: int, marks: int, cocurricular_grades: int, remarks: int, marksheets_detached: int}
     *
     * @throws \RuntimeException when something that must not be deleted still points at it
     */
    public function eraseExam(Exam $exam): array
    {
        $blockers = $this->examBlockers($exam);
        if ($blockers) {
            throw new \RuntimeException(implode('; ', $blockers));
        }

        return DB::transaction(function () use ($exam) {
            $scheduleIds = $exam->schedules()->pluck('id');

            $marks = $scheduleIds->isEmpty()
                ? 0
                : DB::table('exam_marks')->whereIn('exam_schedule_id', $scheduleIds)->delete();

            $schedules = $exam->schedules()->delete();

            $counts = [];
            foreach (self::OWNED_BY_EXAM as $table => $column) {
                $counts[$table] = Schema::hasTable($table)
                    ? DB::table($table)->where($column, $exam->id)->delete()
                    : 0;
            }

            // The documents stay; only the filing label goes.
            $detached = Schema::hasTable('uploaded_marksheets')
                ? DB::table('uploaded_marksheets')->where('exam_id', $exam->id)->update(['exam_id' => null])
                : 0;

            $exam->delete();

            return [
                'schedules' => $schedules,
                'marks' => $marks,
                'cocurricular_grades' => $counts['cocurricular_grades'],
                'remarks' => $counts['student_exam_remarks'],
                'marksheets_detached' => $detached,
            ];
        });
    }

    /**
     * Deletes one subject slot of an exam and the marks entered against it.
     *
     * @return array{marks: int}
     */
    public function eraseSchedule(ExamSchedule $schedule): array
    {
        return DB::transaction(function () use ($schedule) {
            $marks = DB::table('exam_marks')->where('exam_schedule_id', $schedule->id)->delete();
            $schedule->delete();

            return ['marks' => $marks];
        });
    }

    /**
     * Deletes an uploaded marksheet row AND the file behind it.
     *
     * storeUploadedMarksheet() puts the upload on the `public` disk under marksheets/, and
     * writes a `marksheets/external_report_<time>.pdf` placeholder path when no file came
     * with the form. Deleting the row without the file left the PDF readable at
     * /storage/marksheets/… indefinitely, so a child's marksheet stayed on a public URL
     * after the school had deleted it.
     *
     * @return array{file_deleted: bool}
     */
    public function eraseUpload(UploadedMarksheet $upload): array
    {
        $path = $upload->file_path;
        $deleted = false;

        $upload->delete();

        if ($path && Storage::disk('public')->exists($path)) {
            $deleted = Storage::disk('public')->delete($path);
        }

        return ['file_deleted' => (bool) $deleted];
    }

    /**
     * What still uses this exam type. `exams.type` is a free-text label chosen from a fixed
     * dropdown and is NOT a reference to this table, so the only thing pointing here is
     * osm_sessions.exam_type_id — an undeclared reference, which is why the delete has to
     * check it in PHP.
     *
     * @return list<string>
     */
    public function examTypeBlockers(ExamType $type): array
    {
        $blockers = [];

        if (Schema::hasTable('osm_sessions')) {
            $n = DB::table('osm_sessions')->where('exam_type_id', $type->id)->count();
            if ($n > 0) {
                $blockers[] = sprintf('%d OMR evaluation session(s)', $n);
            }
        }

        return $blockers;
    }
}
