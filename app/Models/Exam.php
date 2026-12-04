<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    use HasFactory;
    protected $guarded = [];

    /**
     * The values `exams.type` is allowed to hold, as value => label.
     *
     * This is a label on the exam, not a reference to `exam_types` — that table is the
     * paper-component scheme (Theory, Practical, Viva), and the only thing pointing at it
     * is osm_sessions.exam_type_id. The two were confused: the Add Exam form wrote these
     * values from a hardcoded dropdown while the Type filter on Manage Exams offered
     * `exam_types` names, so six of its seven options could never match a single exam and
     * the seventh ('Periodic Test') only matched because the two lists happened to share
     * a string. Both screens now read this list, so they cannot drift apart again.
     */
    public const TYPES = [
        'Term Exam' => 'Term Examination (Summative)',
        'Periodic Test' => 'Periodic Unit Test (Formative)',
        'Pre-Board' => 'Pre-Board Examination',
        'Final Exam' => 'Final Annual Examination',
        'Remedial' => 'Remedial Assessment',
    ];

    /**
     * Optional academic term tag so a Term 1 (Half Yearly) exam and a Term 2 (Annual)
     * exam in the same session can be paired on the combined CBSE Progress Report.
     */
    public const TERMS = [
        'Term 1' => 'Term 1 (Half Yearly)',
        'Term 2' => 'Term 2 (Annual)',
    ];

    protected $casts = [
        'class_ids' => 'array',
        'is_published' => 'boolean',
        'is_locked' => 'boolean',
    ];

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }

    public function schedules()
    {
        return $this->hasMany(ExamSchedule::class);
    }

    public function uploadedMarksheets()
    {
        return $this->hasMany(UploadedMarksheet::class);
    }

    public function remarks()
    {
        return $this->hasMany(StudentExamRemark::class);
    }

    public function cocurricularGrades()
    {
        return $this->hasMany(CocurricularGrade::class);
    }
}
