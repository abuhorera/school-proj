<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The role template: what every user of a managed role gets unless an admin
 * gave that user their own grants. One row per role + module.
 *
 * When the table holds no rows for a role, the defaults in
 * config/modules.php ('teacher_default') apply instead, so a fresh install
 * behaves exactly as it did before this feature existed.
 */
class RoleModulePermission extends Model
{
    use HasFactory;
    use \App\Models\Concerns\Auditable;

    protected $fillable = [
        'role', 'module', 'can_view', 'can_create', 'can_edit', 'can_delete',
    ];

    protected $casts = [
        'can_view' => 'boolean',
        'can_create' => 'boolean',
        'can_edit' => 'boolean',
        'can_delete' => 'boolean',
    ];

    public function actions(): array
    {
        return array_values(array_filter([
            $this->can_view ? 'view' : null,
            $this->can_create ? 'create' : null,
            $this->can_edit ? 'edit' : null,
            $this->can_delete ? 'delete' : null,
        ]));
    }
}
