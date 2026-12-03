<?php

namespace App\Models;

use App\Support\Modules;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A named, reusable set of module grants an admin can apply to one teacher or
 * to many at once. The presets shipped in config/modules.php are seeded here
 * on first use so they can be tweaked and so new ones live alongside them.
 */
class PermissionPreset extends Model
{
    use HasFactory;
    use \App\Models\Concerns\Auditable;

    protected $fillable = ['name', 'slug', 'description', 'modules', 'is_system', 'created_by'];

    protected $casts = [
        'modules' => 'array',
        'is_system' => 'boolean',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The preset as a full matrix: every module key mapped to the four action
     * flags, with '*' expanded to the actions the module actually supports.
     */
    public function matrix(): array
    {
        return Modules::expandGrants($this->modules ?? []);
    }

    /** How many modules this preset opens up. */
    public function moduleCount(): int
    {
        return count(array_filter($this->matrix(), fn ($flags) => in_array(true, $flags, true)));
    }

    /**
     * Copy the presets declared in config/modules.php into the table, once.
     * Safe to call repeatedly: existing slugs are left alone, so an admin's
     * edits to a shipped preset survive.
     */
    public static function syncSystemPresets(): void
    {
        foreach (config('modules.presets', []) as $slug => $preset) {
            static::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $preset['name'],
                    'description' => $preset['description'] ?? null,
                    'modules' => $preset['modules'] ?? [],
                    'is_system' => true,
                ]
            );
        }
    }
}
