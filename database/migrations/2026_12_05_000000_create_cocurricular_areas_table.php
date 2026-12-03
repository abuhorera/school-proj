<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The co-scholastic areas a school grades, as data rather than as source code.
 *
 * ExamController::cocurricularGrades() built the Cocurricular Grades screen from a
 * hardcoded PHP array of four areas — Work Education, Art Education, Health & Physical
 * Education, Discipline & Moral Ethics — and OfflineExamSeeder repeated the same four
 * literals. The column holding the choice, cocurricular_grades.area_name, is free text, so
 * the grades were stored under whatever string the array happened to contain: a school
 * that grades a fifth area, or calls one of these something else, could not say so, and
 * editing the list in code would orphan every grade already recorded under the old name.
 *
 * The four defaults are inserted here so existing grades keep matching an area that
 * exists. They are rows now, and a school can add to them or retire one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cocurricular_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->default(1)->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->integer('sort_order')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // The same area cannot be listed twice for one school: area_name is what joins
            // a grade to an area, so two rows of the same name would be the same area.
            $table->unique(['school_id', 'name']);
        });

        // Backfill only where there is a school to attach the rows to. On a fresh database
        // the migration runs before any school exists, and school_id is a real foreign key;
        // the defaults come from CocurricularAreaSeeder in that case.
        if (!DB::table('schools')->where('id', 1)->exists()) {
            return;
        }

        $defaults = \App\Models\CocurricularArea::DEFAULTS;

        // Any area that grades were already recorded against is kept too, whatever it is
        // called, so nothing that exists in cocurricular_grades becomes unreachable.
        $recorded = Schema::hasTable('cocurricular_grades')
            ? DB::table('cocurricular_grades')->distinct()->pluck('area_name')->filter()->all()
            : [];

        $names = array_values(array_unique(array_merge($defaults, $recorded)));

        $rows = [];
        foreach ($names as $i => $name) {
            $rows[] = [
                'school_id' => 1,
                'name' => $name,
                'sort_order' => $i + 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($rows) {
            DB::table('cocurricular_areas')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cocurricular_areas');
    }
};
