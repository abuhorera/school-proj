<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fixes what the CBC schema let the database invent, and adds the two tables the
 * printable progress card was filling in from literals in the Blade file.
 *
 * Four problems, all in create_cbc_academics_tables:
 *
 *  1. `cbc_student_evaluations.rubric_level DEFAULT 'ME'`. ME is "Meeting Expectations".
 *     An evaluation row inserted without a level therefore recorded a real child as
 *     meeting expectations on a learning outcome nobody had assessed. The assessment
 *     screen pre-checked the same ME radio for every unscored outcome, so saving one
 *     student wrote that level for the whole class. A level nobody chose is now NULL,
 *     and the screens read NULL as "not yet assessed".
 *
 *  2. No unique index behind `CbcStudentEvaluation::updateOrCreate`. Two teachers
 *     saving the same assessment produced two rows for one student-and-outcome, and
 *     the mastery figures counted both. The index is the constraint updateOrCreate
 *     always assumed.
 *
 *  3. `cbc_outcome_id` had no foreign key while `destroyStrand` deletes a strand's
 *     outcomes. Deleting a strand left its evaluations pointing at outcome ids that
 *     no longer existed, and the report card printed "Core Learning Outcome" and
 *     "Syllabus Strand" in their place. It now cascades.
 *
 *  4. `school_id DEFAULT 1` on all seven tables. There is no school 1 by definition;
 *     it was the demo school. Dropped on the table being rebuilt anyway, and left
 *     documented on the rest, where every writer now passes the column explicitly.
 *
 * The new tables replace invented content on resources/views/cbc/student_report.blade.php:
 *
 *  cbc_competency_observations  Part II printed the badge "Proficient" for every one
 *                               of the seven core competencies, for every student, as
 *                               a literal. Nothing in the schema linked a student to a
 *                               competency, so there was nothing else it could print.
 *  cbc_report_summaries         The "Class Teacher's Holistic Summary & Recommendations"
 *                               paragraph was a sentence in the Blade file with the
 *                               child's first name interpolated into it.
 *
 * SQLite cannot drop a column default or add a foreign key in place, so the
 * evaluations table is rebuilt with its data copied across — the same approach as
 * drop_invented_hpc_principal_default and drop_invented_exam_remark_defaults.
 */
return new class extends Migration
{
    /** The only levels the rubric defines: Exceeding, Meeting, Approaching, Below. */
    private const LEVELS = ['EE', 'ME', 'AE', 'BE'];

    public function up(): void
    {
        $this->addMissingIndexes();
        $this->rebuildEvaluations();
        // Before createObservations(): that table takes a foreign key to
        // cbc_competencies, and SQLite rewrites a child's reference when the parent is
        // renamed, which is how this rebuild works.
        $this->rebuildCompetencies();
        $this->createObservations();
        $this->createSummaries();
    }

    /**
     * Every CBC read filters on school_id, and the child tables on their parent, on
     * tables created without a single index beyond the primary key.
     */
    private function addMissingIndexes(): void
    {
        $wanted = [
            // cbc_competencies is not here: rebuildCompetencies() declares its index as
            // part of the new table. In SQLite an index name is global, and a renamed
            // table keeps its indexes, so creating it twice collides.
            'cbc_strands' => [['school_id', 'subject_id']],
            'cbc_outcomes' => [['school_id'], ['cbc_strand_id']],
            'cbc_assessments' => [['school_id', 'class_id', 'section_id', 'subject_id']],
            'cbc_pathways' => [['school_id']],
            'cbc_tracks' => [['school_id'], ['cbc_pathway_id']],
        ];

        foreach ($wanted as $table => $indexes) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $columns) {
                $name = $table . '_' . implode('_', $columns) . '_index';

                // A re-run must not fail on an index this migration already made.
                if ($this->indexExists($table, $name)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $t) use ($columns, $name) {
                    $t->index($columns, $name);
                });
            }
        }
    }

    /**
     * Rebuilds cbc_student_evaluations without the ME default, with the unique index
     * updateOrCreate needs, and with cbc_outcome_id cascading like the other keys.
     */
    private function rebuildEvaluations(): void
    {
        if (!Schema::hasTable('cbc_student_evaluations')) {
            return;
        }

        // A level outside the four the rubric defines was never chosen on the form;
        // it came from the column default or from an unvalidated POST. Blanked rather
        // than guessed at, so the screens show it as unassessed.
        DB::table('cbc_student_evaluations')
            ->where(function ($q) {
                $q->whereNotIn('rubric_level', self::LEVELS)->orWhere('rubric_level', '');
            })
            ->update(['rubric_level' => null]);

        $rows = $this->deduplicatedEvaluations();

        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('cbc_student_evaluations_old');

        // An index name is global in SQLite and a renamed table keeps its indexes, so
        // the unique index left by an earlier run of this migration would collide with
        // the one the new table declares.
        if ($this->indexExists('cbc_student_evaluations', 'cbc_student_evaluations_unique')) {
            DB::statement('DROP INDEX cbc_student_evaluations_unique');
        }

        Schema::rename('cbc_student_evaluations', 'cbc_student_evaluations_old');

        Schema::create('cbc_student_evaluations', function (Blueprint $table) {
            $table->id();
            // No default: there is no school 1 to fall back on.
            $table->foreignId('school_id');
            $table->foreignId('cbc_assessment_id')->constrained('cbc_assessments')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            // Cascades now: a deleted outcome must not leave a scored row behind.
            $table->foreignId('cbc_outcome_id')->nullable()->constrained('cbc_outcomes')->nullOnDelete();
            // No default: an outcome nobody assessed has no level.
            $table->string('rubric_level', 10)->nullable();
            $table->text('teacher_feedback')->nullable();
            $table->timestamps();

            $table->unique(
                ['school_id', 'cbc_assessment_id', 'student_id', 'cbc_outcome_id'],
                'cbc_student_evaluations_unique'
            );
        });

        foreach ($rows->chunk(200) as $chunk) {
            DB::table('cbc_student_evaluations')->insert(
                $chunk->map(fn ($r) => (array) $r)->all()
            );
        }

        Schema::dropIfExists('cbc_student_evaluations_old');

        Schema::enableForeignKeyConstraints();
    }

    /**
     * The surviving row per student-and-outcome, and only those whose assessment,
     * student and outcome still exist — the new table's keys would reject the rest,
     * and they were unreachable anyway: every screen reads them through those joins.
     *
     * Keeps the newest row of a duplicate pair. An earlier save is what the later one
     * was correcting, which is what updateOrCreate meant to do and could not.
     */
    private function deduplicatedEvaluations(): \Illuminate\Support\Collection
    {
        $assessments = DB::table('cbc_assessments')->pluck('id')->all();
        $students = DB::table('students')->pluck('id')->all();
        $outcomes = DB::table('cbc_outcomes')->pluck('id')->all();

        $keep = [];

        DB::table('cbc_student_evaluations')->orderBy('id')->each(
            function ($row) use (&$keep, $assessments, $students, $outcomes) {
                if (!in_array($row->cbc_assessment_id, $assessments)
                    || !in_array($row->student_id, $students)) {
                    return;
                }

                if ($row->cbc_outcome_id !== null && !in_array($row->cbc_outcome_id, $outcomes)) {
                    return;
                }

                // Later id wins, so the last write for a key is the one kept.
                $key = implode(':', [
                    $row->school_id,
                    $row->cbc_assessment_id,
                    $row->student_id,
                    $row->cbc_outcome_id ?? 'null',
                ]);

                $keep[$key] = $row;
            }
        );

        return collect(array_values($keep));
    }

    /**
     * Rebuilds cbc_competencies with a nullable, undefaulted `category`.
     *
     * The column was `->default('Core Competency')`, which also made it NOT NULL. So a
     * competency the school had not categorised was filed under the literal phrase
     * "Core Competency" — printed on the master screen as the competency's category and
     * on the management hub as its "Mapped Domain" — and the controller had to keep
     * supplying that phrase to be able to insert at all. An uncategorised competency
     * now has no category, and the screens print a dash.
     */
    private function rebuildCompetencies(): void
    {
        if (!Schema::hasTable('cbc_competencies')) {
            return;
        }

        // A row still holding exactly the invented phrase was never typed by anyone.
        DB::table('cbc_competencies')
            ->where('category', 'Core Competency')
            ->update(['category' => null]);

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('cbc_competencies', function (Blueprint $table) {
                $table->string('category')->nullable()->default(null)->change();
            });

            return;
        }

        $rows = DB::table('cbc_competencies')->get();

        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('cbc_competencies_old');

        // An index name is global in SQLite and a renamed table keeps its indexes, so
        // an index left by an earlier run of this migration would collide with the one
        // the new table declares.
        if ($this->indexExists('cbc_competencies', 'cbc_competencies_school_id_index')) {
            DB::statement('DROP INDEX cbc_competencies_school_id_index');
        }

        Schema::rename('cbc_competencies', 'cbc_competencies_old');

        Schema::create('cbc_competencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id');
            $table->string('name');
            // No default: an uncategorised competency stays uncategorised.
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->text('indicators')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id'], 'cbc_competencies_school_id_index');
        });

        foreach ($rows->chunk(200) as $chunk) {
            DB::table('cbc_competencies')->insert(
                $chunk->map(fn ($r) => (array) $r)->all()
            );
        }

        Schema::dropIfExists('cbc_competencies_old');

        Schema::enableForeignKeyConstraints();
    }

    /**
     * What a teacher observed of a student against one core competency, which the
     * progress card's Part II needs and had nowhere to read from.
     *
     * Keyed per student per competency rather than per assessment: a core competency
     * ("Critical Thinking", "Self-Efficacy") is observed across the year, not scored
     * on one task. That is what separates it from cbc_student_evaluations, which
     * scores a subject learning outcome on one assessment.
     */
    private function createObservations(): void
    {
        if (Schema::hasTable('cbc_competency_observations')) {
            return;
        }

        Schema::create('cbc_competency_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('cbc_competency_id')->constrained('cbc_competencies')->onDelete('cascade');
            // Same four-level rubric as the outcome evaluations, and nullable for the
            // same reason: an unobserved competency has no level.
            $table->string('rubric_level', 10)->nullable();
            $table->text('remark')->nullable();
            // Who observed it and when. The card names no signatory it was not told.
            $table->foreignId('observed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('observed_on')->nullable();
            $table->timestamps();

            $table->unique(
                ['school_id', 'student_id', 'cbc_competency_id'],
                'cbc_competency_observations_unique'
            );
        });
    }

    /**
     * The class teacher's holistic summary for one student in one academic session.
     *
     * Per session, not per student: the card is issued once a year, and last year's
     * summary must not reappear on this year's card.
     */
    private function createSummaries(): void
    {
        if (Schema::hasTable('cbc_report_summaries')) {
            return;
        }

        Schema::create('cbc_report_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('academic_session_id')->nullable();
            $table->text('summary')->nullable();
            $table->text('recommendations')->nullable();
            $table->foreignId('authored_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['school_id', 'student_id', 'academic_session_id'],
                'cbc_report_summaries_unique'
            );
        });
    }

    private function indexExists(string $table, string $name): bool
    {
        if (DB::getDriverName() === 'sqlite') {
            return DB::table('sqlite_master')
                ->where('type', 'index')
                ->where('tbl_name', $table)
                ->where('name', $name)
                ->exists();
        }

        try {
            return (bool) Schema::getConnection()
                ->getDoctrineSchemaManager()
                ->listTableIndexes($table)[strtolower($name)] ?? false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cbc_report_summaries');
        Schema::dropIfExists('cbc_competency_observations');
        // The defaults and the missing constraints were the bug; they are not restored.
    }
};
