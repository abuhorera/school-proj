<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use \App\Models\Concerns\Auditable;
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'school_id',
        'must_change_password',
        'module_access_mode',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'module_access_updated_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * New accounts get the least-privileged role. (The column's database default
     * is SCHOOL_ADMIN, which would make every new account an admin.)
     */
    protected $attributes = [
        'role' => 'TEACHER',
    ];

    /** Role key as used in config/permissions.php, e.g. "ACCOUNTANT". */
    public function getRoleKeyAttribute(): string
    {
        return \App\Support\Permissions::normaliseRole($this->role);
    }

    public function getRoleLabelAttribute(): string
    {
        return config('permissions.labels.' . $this->role_key, $this->role_key);
    }

    // ───────────────────────────── module access ─────────────────────────────

    /** This user's own module grants (empty while they inherit the role). */
    public function modulePermissions()
    {
        return $this->hasMany(UserModulePermission::class);
    }

    /** True when an admin manages this account's modules one by one. */
    public function hasCustomModuleAccess(): bool
    {
        return $this->module_access_mode === 'custom';
    }

    /** True when module grants decide what this account can open. */
    public function isModuleManaged(): bool
    {
        return \App\Support\ModuleAccess::isManaged($this);
    }

    /** May this user do $action in $module? */
    public function allowsModule(string $module, string $action = 'view'): bool
    {
        return \App\Support\ModuleAccess::allows($this, $module, $action);
    }

    /** module key → ['view' => bool, 'create' => bool, …] for every module. */
    public function moduleMatrix(): array
    {
        return \App\Support\ModuleAccess::matrixFor($this);
    }

    /** Module keys this user can open, in registry order. */
    public function visibleModules(): array
    {
        return \App\Support\ModuleAccess::visibleModules($this);
    }
}
