<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A co-scholastic area the school grades on the report card.
 *
 * `cocurricular_grades.area_name` stores the area by name, so renaming a row here does not
 * move the grades already recorded against the old name — which is why the screen offers
 * retiring an area (is_active) rather than editing its name.
 */
class CocurricularArea extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * The areas a school starts with, used by the seeder and by the migration that
     * created this table. They are a starting point, not a fixed list: the point of the
     * table is that the school can change them.
     */
    public const DEFAULTS = [
        'Work Education (Cookery, Gardening)',
        'Art Education (Drawing & Sketching)',
        'Health & Physical Education (Sports)',
        'Discipline & Moral Ethics',
    ];

    /** Lists the default areas for a school that has none. @return int rows created */
    public static function seedDefaults(int $schoolId = 1): int
    {
        $created = 0;

        foreach (self::DEFAULTS as $i => $name) {
            $area = static::firstOrCreate(
                ['school_id' => $schoolId, 'name' => $name],
                ['sort_order' => $i + 1, 'is_active' => true]
            );

            $created += $area->wasRecentlyCreated ? 1 : 0;
        }

        return $created;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function grades()
    {
        return $this->hasMany(CocurricularGrade::class, 'area_name', 'name');
    }
}
