<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stops the database itself naming the principal who signs every HPC progress card.
 *
 * `hpc_card_settings` was created with `principal_name DEFAULT 'Dr. Rajesh Sharma'`. The
 * name is printed as the signatory on the printable card and the parents' keepsake card,
 * so any settings row inserted without the column — which is what happened the first time
 * anyone opened the Card Appearance screen — signed real children's NEP-2020 report cards
 * with a demo person.
 *
 * The controller default and the three view fallbacks were the other layers doing this and
 * are fixed; this is the last one, and the one that survived data:purge-demo clearing the
 * column, because the next insert put it straight back.
 *
 * Same approach as drop_invented_exam_remark_defaults: SQLite cannot drop a column default
 * in place, so the table is rebuilt with the data copied across.
 */
return new class extends Migration
{
    private const INVENTED = 'Dr. Rajesh Sharma';

    public function up(): void
    {
        if (!Schema::hasTable('hpc_card_settings')) {
            return;
        }

        // A row still holding exactly the invented name was never typed by anyone, so it is
        // cleared rather than left to look like the school's own entry.
        DB::table('hpc_card_settings')
            ->where('principal_name', self::INVENTED)
            ->update(['principal_name' => null]);

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE hpc_card_settings ALTER COLUMN principal_name DROP DEFAULT');

            return;
        }

        $rows = DB::table('hpc_card_settings')->get();

        Schema::rename('hpc_card_settings', 'hpc_card_settings_old');

        Schema::create('hpc_card_settings', function ($table) {
            $table->id();
            $table->string('emblem_path')->nullable();
            $table->string('edition_label')->nullable();
            $table->string('theme')->default('playful');
            $table->boolean('show_radar_chart')->default(true);
            $table->boolean('show_monthly_attendance')->default(true);
            $table->boolean('show_health_metrics')->default(true);
            // No default: an unnamed signatory stays unnamed.
            $table->string('principal_name')->nullable();
            $table->timestamps();
        });

        foreach ($rows->chunk(200) as $chunk) {
            DB::table('hpc_card_settings')->insert(
                $chunk->map(fn ($r) => (array) $r)->all()
            );
        }

        Schema::dropIfExists('hpc_card_settings_old');
    }

    public function down(): void
    {
        // The default was the bug; it is not restored.
    }
};
