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

    public const CATEGORY_COSCHOLASTIC = 'co_scholastic';
    public const CATEGORY_DISCIPLINE = 'discipline';

    public const CATEGORIES = [
        self::CATEGORY_COSCHOLASTIC => 'Co-Scholastic Area',
        self::CATEGORY_DISCIPLINE => 'Discipline',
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

    /** Standard 10 Co-Scholastic activities (3-Point Grading Scale) from the CBSE Progress Report. */
    public const CBSE_COSCHOLASTIC_DEFAULTS = [
        'DRAWING',
        'SUPW',
        'PHYSICAL EDUCATION',
        'DANCE',
        'MUSIC',
        'CONVERSATION',
        'SCIENTIFIC SKILL',
        'THINKING SKILL',
        'SPECIAL SKILL',
        'SPORTS',
    ];

    /** Standard 10 Discipline elements (3-Point Grading Scale) from the CBSE Progress Report. */
    public const CBSE_DISCIPLINE_DEFAULTS = [
        'REGULARITY',
        'PUNCTUALITY',
        'SINCERITY',
        'VALUES',
        'RESPECTFULNESS OF RULES',
        'ATTITUDE TOWARDS TEACHERS',
        'ATTITUDE TOWARDS SCHOOLMATES',
        'NEATNESS IN PERSON',
        'ATTITUDE TOWARDS NATION',
        'BEHAVIOUR',
    ];

    /** Lists the default areas for a school that has none. @return int rows created */
    public static function seedDefaults(int $schoolId = 1): int
    {
        $created = 0;

        foreach (self::DEFAULTS as $i => $name) {
            $category = str_contains(strtolower($name), 'discipline')
                ? self::CATEGORY_DISCIPLINE
                : self::CATEGORY_COSCHOLASTIC;

            $area = static::firstOrCreate(
                ['school_id' => $schoolId, 'name' => $name],
                ['category' => $category, 'sort_order' => $i + 1, 'is_active' => true]
            );

            $created += $area->wasRecentlyCreated ? 1 : 0;
        }

        return $created;
    }

    /** Seeds the 10 Co-Scholastic + 10 Discipline standard CBSE report card items. @return int rows created */
    public static function seedCbseStandardAreas(int $schoolId = 1): int
    {
        $created = 0;
        $order = (int) (static::where('school_id', $schoolId)->max('sort_order') ?? 0);

        foreach (self::CBSE_COSCHOLASTIC_DEFAULTS as $name) {
            $order++;
            $area = static::firstOrCreate(
                ['school_id' => $schoolId, 'name' => $name],
                ['category' => self::CATEGORY_COSCHOLASTIC, 'sort_order' => $order, 'is_active' => true]
            );
            $created += $area->wasRecentlyCreated ? 1 : 0;
        }

        foreach (self::CBSE_DISCIPLINE_DEFAULTS as $name) {
            $order++;
            $area = static::firstOrCreate(
                ['school_id' => $schoolId, 'name' => $name],
                ['category' => self::CATEGORY_DISCIPLINE, 'sort_order' => $order, 'is_active' => true]
            );
            $created += $area->wasRecentlyCreated ? 1 : 0;
        }

        return $created;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeCoScholastic($query)
    {
        return $query->where('category', self::CATEGORY_COSCHOLASTIC);
    }

    public function scopeDiscipline($query)
    {
        return $query->where('category', self::CATEGORY_DISCIPLINE);
    }

    public function grades()
    {
        return $this->hasMany(CocurricularGrade::class, 'area_name', 'name');
    }
}
