<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamSchedule extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function marks()
    {
        return $this->hasMany(ExamMark::class);
    }

    /**
     * Whether this schedule uses the CBSE 4-component breakdown
     * (Periodic + Note Book + SEA + Half Yearly / Annual).
     */
    public function hasComponentScheme(): bool
    {
        return $this->periodic_max !== null
            || $this->notebook_max !== null
            || $this->sea_max !== null
            || $this->written_max !== null;
    }

    public function componentMaxes(): array
    {
        if (!$this->hasComponentScheme()) {
            $max = (float) ($this->max_marks ?: 100);

            return [
                'periodic' => 0.0,
                'notebook' => 0.0,
                'sea' => 0.0,
                'written' => $max,
                'total' => $max,
            ];
        }

        $p = (float) ($this->periodic_max ?? 0);
        $nb = (float) ($this->notebook_max ?? 0);
        $sea = (float) ($this->sea_max ?? 0);
        $w = (float) ($this->written_max ?? 0);

        return [
            'periodic' => $p,
            'notebook' => $nb,
            'sea' => $sea,
            'written' => $w,
            'total' => round($p + $nb + $sea + $w, 2),
        ];
    }
}

