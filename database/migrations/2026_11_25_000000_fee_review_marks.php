<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data Review (FEES_UPGRADE_PLAN U6): a person looked at an odd record and decided it is fine
 * as it is. The note and name are kept; the record stops being listed as needing review.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('fee_review_marks')) {
            Schema::create('fee_review_marks', function (Blueprint $table) {
                $table->id();
                $table->string('kind', 20);                 // item, receipt, student, concession
                $table->unsignedBigInteger('subject_id');
                $table->string('note', 500);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->dateTime('created_at');
                $table->unique(['kind', 'subject_id'], 'fee_review_marks_unique');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('fee_review_marks');
    }
};
