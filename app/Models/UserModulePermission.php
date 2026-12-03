<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One row = "user X may do these things in module Y".
 *
 * A user who has any rows here is on custom access: a module with no row is
 * closed to them. Users with no rows inherit the role template
 * (RoleModulePermission), so an empty table means nothing changed for anyone.
 */
class UserModulePermission extends Model
{
    use HasFactory;
    use \App\Models\Concerns\Auditable;

    protected $fillable = [
        'user_id', 'module', 'can_view', 'can_create', 'can_edit', 'can_delete', 'granted_by',
    ];

    protected $casts = [
        'can_view' => 'boolean',
        'can_create' => 'boolean',
        'can_edit' => 'boolean',
        'can_delete' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function grantedBy()
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    /** The actions this row allows, e.g. ['view', 'edit']. */
    public function actions(): array
    {
        return array_values(array_filter([
            $this->can_view ? 'view' : null,
            $this->can_create ? 'create' : null,
            $this->can_edit ? 'edit' : null,
            $this->can_delete ? 'delete' : null,
        ]));
    }

    /** True when the row grants nothing — the module is effectively closed. */
    public function isEmpty(): bool
    {
        return $this->actions() === [];
    }
}
