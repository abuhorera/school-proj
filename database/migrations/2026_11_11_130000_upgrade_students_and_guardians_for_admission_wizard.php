<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // 1. Upgrade students table
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'middle_name')) {
                $table->string('middle_name')->nullable()->after('first_name');
            }
            if (!Schema::hasColumn('students', 'national_id_number')) {
                $table->string('national_id_number')->nullable()->after('religion');
            }
            if (!Schema::hasColumn('students', 'mother_tongue')) {
                $table->string('mother_tongue')->nullable()->after('national_id_number');
            }
            if (!Schema::hasColumn('students', 'place_of_birth')) {
                $table->string('place_of_birth')->nullable()->after('mother_tongue');
            }
            if (!Schema::hasColumn('students', 'nationality')) {
                $table->string('nationality')->nullable()->default('Indian')->after('place_of_birth');
            }
            if (!Schema::hasColumn('students', 'student_phone')) {
                $table->string('student_phone')->nullable()->after('nationality');
            }
            if (!Schema::hasColumn('students', 'student_email')) {
                $table->string('student_email')->nullable()->after('student_phone');
            }
            if (!Schema::hasColumn('students', 'previous_school_details')) {
                $table->text('previous_school_details')->nullable()->after('student_email');
            }
            if (!Schema::hasColumn('students', 'opening_due_balance')) {
                $table->decimal('opening_due_balance', 10, 2)->default(0)->after('previous_school_details');
            }
            if (!Schema::hasColumn('students', 'bank_name')) {
                $table->string('bank_name')->nullable()->after('opening_due_balance');
            }
            if (!Schema::hasColumn('students', 'bank_account_no')) {
                $table->string('bank_account_no')->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('students', 'ifsc_code')) {
                $table->string('ifsc_code')->nullable()->after('bank_account_no');
            }
            if (!Schema::hasColumn('students', 'current_address')) {
                $table->text('current_address')->nullable()->after('ifsc_code');
            }
            if (!Schema::hasColumn('students', 'permanent_address')) {
                $table->text('permanent_address')->nullable()->after('current_address');
            }
            if (!Schema::hasColumn('students', 'custom_fields')) {
                $table->text('custom_fields')->nullable()->after('permanent_address');
            }
        });

        // 2. Upgrade guardians table
        Schema::table('guardians', function (Blueprint $table) {
            if (!Schema::hasColumn('guardians', 'parent_account_id')) {
                $table->unsignedBigInteger('parent_account_id')->nullable()->after('student_id');
            }
            if (!Schema::hasColumn('guardians', 'father_middle_name')) {
                $table->string('father_middle_name')->nullable()->after('father_name');
            }
            if (!Schema::hasColumn('guardians', 'father_occupation')) {
                $table->string('father_occupation')->nullable()->after('father_phone');
            }
            if (!Schema::hasColumn('guardians', 'father_qualification')) {
                $table->string('father_qualification')->nullable()->after('father_occupation');
            }
            if (!Schema::hasColumn('guardians', 'father_aadhaar')) {
                $table->string('father_aadhaar')->nullable()->after('father_qualification');
            }
            if (!Schema::hasColumn('guardians', 'father_photo')) {
                $table->string('father_photo')->nullable()->after('father_aadhaar');
            }
            if (!Schema::hasColumn('guardians', 'mother_middle_name')) {
                $table->string('mother_middle_name')->nullable()->after('mother_name');
            }
            if (!Schema::hasColumn('guardians', 'mother_occupation')) {
                $table->string('mother_occupation')->nullable()->after('mother_phone');
            }
            if (!Schema::hasColumn('guardians', 'mother_qualification')) {
                $table->string('mother_qualification')->nullable()->after('mother_occupation');
            }
            if (!Schema::hasColumn('guardians', 'mother_aadhaar')) {
                $table->string('mother_aadhaar')->nullable()->after('mother_qualification');
            }
            if (!Schema::hasColumn('guardians', 'mother_photo')) {
                $table->string('mother_photo')->nullable()->after('mother_aadhaar');
            }
            if (!Schema::hasColumn('guardians', 'parent_email')) {
                $table->string('parent_email')->nullable()->after('mother_photo');
            }
            if (!Schema::hasColumn('guardians', 'guardian_is')) {
                $table->string('guardian_is')->default('father')->after('parent_email');
            }
            if (!Schema::hasColumn('guardians', 'guardian_name')) {
                $table->string('guardian_name')->nullable()->after('guardian_is');
            }
            if (!Schema::hasColumn('guardians', 'guardian_relation')) {
                $table->string('guardian_relation')->nullable()->after('guardian_name');
            }
            if (!Schema::hasColumn('guardians', 'guardian_phone')) {
                $table->string('guardian_phone')->nullable()->after('guardian_relation');
            }
            if (!Schema::hasColumn('guardians', 'guardian_occupation')) {
                $table->string('guardian_occupation')->nullable()->after('guardian_phone');
            }
            if (!Schema::hasColumn('guardians', 'emergency_contact_name')) {
                $table->string('emergency_contact_name')->nullable()->after('guardian_occupation');
            }
            if (!Schema::hasColumn('guardians', 'emergency_contact_phone')) {
                $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_name');
            }
            if (!Schema::hasColumn('guardians', 'guardian_address')) {
                $table->text('guardian_address')->nullable()->after('emergency_contact_phone');
            }
        });

        // 3. Create student_documents table
        if (!Schema::hasTable('student_documents')) {
            Schema::create('student_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
                $table->string('name');
                $table->string('file_path');
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('file_type')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('student_documents');
    }
};

