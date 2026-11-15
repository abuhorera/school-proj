<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A reusable fee head (Tuition, Transport, Exam, …). Fee groups use heads
 * through fee_types, so the same head can be reported on across groups.
 */
class FeeHead extends Model
{
    use \App\Models\Concerns\Auditable;

    protected $fillable = ['school_id', 'name', 'code', 'description', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function feeTypes()
    {
        return $this->hasMany(FeeType::class, 'fee_head_id');
    }

    /** Find a head by name (case-insensitive) or create it. */
    public static function findOrCreateByName(string $name, int $schoolId = 1): self
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));

        return static::where('school_id', $schoolId)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first()
            ?? static::create(['school_id' => $schoolId, 'name' => $name, 'is_active' => true]);
    }
}
