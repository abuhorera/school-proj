<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Removes the records CbcAcademicsSeeder put in, and which the CBC screens offered
 * three buttons to put back ("Seed Default Frameworks", "Reload 7 Defaults",
 * "Load Default 7 Competencies" — all routed to cbc.competencies.seed).
 *
 * The seeder was never registered in DatabaseSeeder. Its only caller was
 * CbcAcademicsController@seedDefaults, reachable by any teacher with "edit" on the
 * module, so this content arrived in live databases by someone clicking a button
 * labelled as setup. The seeder, the route and the three buttons are deleted in the
 * same change; this clears what they already wrote.
 *
 * The worst of it is the evaluations. For the first ten real students in the school,
 * against every learning outcome in the database, it wrote a rubric level picked at
 * random from ['EE','ME','ME','AE'] and one fixed sentence of teacher feedback —
 * invented assessment records about named children, which the printable NEP-2020
 * progress card then presented as their official competency profile.
 *
 * Matching is exact and conservative. A row is deleted only when it still carries
 * the seeder's own literal name, code or description, so anything a school edited or
 * typed itself is left alone. Nothing here is keyed on id.
 */
return new class extends Migration
{
    /** The one feedback sentence the seeder wrote on every evaluation it created. */
    private const SEEDED_FEEDBACK =
        'Demonstrates thorough observation and documented observations accurately in the field notebook.';

    /** Seeded assessments, by the exact titles the seeder used as its firstOrCreate key. */
    private const SEEDED_ASSESSMENTS = [
        'Term 1 Environmental Science Fieldwork & Biodiversity',
        'Mathematics Pattern Formulation & Problem Solving Task',
    ];

    /** Seeded strands, by name and the code the seeder gave them. */
    private const SEEDED_STRANDS = [
        ['Numbers, Fractions & Algebra', 'MTH-STR-01'],
        ['Geometry, Mensuration & Spatial Reasoning', 'MTH-STR-02'],
        ['Living Things & Environmental Ecosystems', 'SCI-STR-01'],
    ];

    /** Seeded outcomes, by name and code. */
    private const SEEDED_OUTCOMES = [
        ['Applies fractional operations in practical real-world contexts', 'LO-MTH-101'],
        ['Identifies algebraic patterns and formulates linear equations', 'LO-MTH-102'],
        ['Constructs geometric shapes using compass and straightedge', 'LO-MTH-201'],
        ['Conducts ecological surveys and classifies plant specimens', 'LO-SCI-101'],
        ['Analyzes human impact on local watershed conservation', 'LO-SCI-102'],
    ];

    /** Seeded pathways, by name and the description the seeder wrote. */
    private const SEEDED_PATHWAYS = [
        [
            'STEM (Science, Technology, Engineering & Mathematics)',
            'Focuses on empirical investigation, mathematical rigor, computing, robotics, and medical science.',
        ],
        [
            'Arts, Design & Sports Science Pathway',
            'Fosters creative expression, visual communication, performing arts, and physical education excellence.',
        ],
        [
            'Social Sciences & Humanities Pathway',
            'Explores governance, jurisprudence, history, international relations, and economic philosophy.',
        ],
    ];

    /** Seeded tracks, by name and description. */
    private const SEEDED_TRACKS = [
        [
            'Pure Sciences & Biomedical Track',
            'Designed for aspiring physicians, biochemists, geneticists, and research scientists.',
        ],
        [
            'Computer Science & AI Engineering Track',
            'Designed for software engineers, robotics developers, and data scientists.',
        ],
        [
            'Visual Arts, UI/UX & Design Track',
            'Geared towards architecture, graphic design, animation, and fashion technology.',
        ],
        [
            'Public Policy, Law & International Relations Track',
            'Designed for legal advocates, diplomats, civil servants, and sociologists.',
        ],
    ];

    /**
     * Seeded competencies, by name and the description the seeder wrote.
     *
     * The names alone are generic NEP-2020 vocabulary a school might well have typed
     * itself, so the description has to match too. A school that kept the name and
     * wrote its own definition keeps the row.
     */
    private const SEEDED_COMPETENCIES = [
        [
            'Communication & Collaboration',
            'Ability to clearly articulate thoughts, actively listen to diverse perspectives, and cooperate effectively in multidisciplinary teams.',
        ],
        [
            'Critical Thinking & Problem Solving',
            'Synthesizes information from multiple sources, identifies logical fallacies, and formulates evidence-based solutions.',
        ],
        [
            'Creativity & Imagination',
            'Generates original concepts, experiments with novel techniques, and views situations from unconventional viewpoints.',
        ],
        [
            'Citizenship & Social Responsibility',
            'Understands constitutional values, environmental sustainability, human rights, and active civic participation.',
        ],
        [
            'Digital Literacy & Computational Thinking',
            'Navigates digital environments safely, analyzes data trends, and understands algorithmic logic and cybersecurity.',
        ],
        [
            'Learning to Learn (Metacognition)',
            'Reflects upon personal learning styles, manages time effectively, and sets ambitious independent learning goals.',
        ],
        [
            'Self-Efficacy & Emotional Well-being',
            'Maintains emotional balance, exercises self-discipline, and exhibits confidence in facing adversity.',
        ],
    ];

    public function up(): void
    {
        // Evaluations first and by their own marker, so the invented grades go even if
        // a school has since renamed the assessment that carries them.
        if (Schema::hasTable('cbc_student_evaluations')) {
            DB::table('cbc_student_evaluations')
                ->where('teacher_feedback', self::SEEDED_FEEDBACK)
                ->delete();
        }

        // Deleting an assessment cascades its remaining evaluations.
        if (Schema::hasTable('cbc_assessments')) {
            DB::table('cbc_assessments')
                ->whereIn('title', self::SEEDED_ASSESSMENTS)
                ->delete();
        }

        if (Schema::hasTable('cbc_outcomes')) {
            foreach (self::SEEDED_OUTCOMES as [$name, $code]) {
                DB::table('cbc_outcomes')->where('name', $name)->where('code', $code)->delete();
            }
        }

        // Deleting a strand cascades any outcome still under it.
        if (Schema::hasTable('cbc_strands')) {
            foreach (self::SEEDED_STRANDS as [$name, $code]) {
                DB::table('cbc_strands')->where('name', $name)->where('code', $code)->delete();
            }
        }

        if (Schema::hasTable('cbc_tracks')) {
            foreach (self::SEEDED_TRACKS as [$name, $description]) {
                DB::table('cbc_tracks')
                    ->where('name', $name)
                    ->where('description', $description)
                    ->delete();
            }
        }

        // Deleting a pathway cascades its tracks.
        if (Schema::hasTable('cbc_pathways')) {
            foreach (self::SEEDED_PATHWAYS as [$name, $description]) {
                DB::table('cbc_pathways')
                    ->where('name', $name)
                    ->where('description', $description)
                    ->delete();
            }
        }

        if (Schema::hasTable('cbc_competencies')) {
            foreach (self::SEEDED_COMPETENCIES as [$name, $description]) {
                DB::table('cbc_competencies')
                    ->where('name', $name)
                    ->where('description', $description)
                    ->delete();
            }
        }
    }

    public function down(): void
    {
        // Deliberately irreversible: the seeder that produced these rows is deleted,
        // and inventing them a second time is the thing this migration exists to undo.
    }
};
