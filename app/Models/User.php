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
        'must_change_password' => 'boolean',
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

    /** True when this account is a teacher (managed academic role). */
    public function isTeacher(): bool
    {
        return $this->role_key === 'TEACHER';
    }

    public function isStudent(): bool
    {
        return $this->role_key === 'STUDENT';
    }

    public function isParent(): bool
    {
        return $this->role_key === 'PARENT';
    }

    public function isPortalUser(): bool
    {
        return $this->isStudent() || $this->isParent();
    }

    /** Linked Student profile (via students.user_id or email fallback in same school). */
    public function studentProfile(): ?Student
    {
        $byUser = Student::where('user_id', $this->id)->first();
        if ($byUser) {
            return $byUser;
        }

        if (!$this->email) {
            return null;
        }

        return Student::where('school_id', $this->school_id ?? 1)
            ->where(function ($q) {
                $email = strtolower(trim($this->email));
                $q->whereRaw('LOWER(student_email) = ?', [$email]);
            })
            ->first();
    }

    /**
     * Students accessible to this Student or Parent account.
     *
     * @return \Illuminate\Support\Collection<int, Student>
     */
    public function linkedStudents()
    {
        if ($this->isStudent()) {
            $st = $this->studentProfile();

            return $st ? collect([$st->loadMissing(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'house'])]) : collect();
        }

        if ($this->isParent()) {
            $email = $this->email ? strtolower(trim($this->email)) : null;

            return Student::where('school_id', $this->school_id ?? 1)
                ->whereHas('guardian', function ($q) use ($email) {
                    $q->where('parent_account_id', $this->id);
                    if ($email) {
                        $q->orWhereRaw('LOWER(parent_email) = ?', [$email]);
                    }
                })
                ->with(['latestEnrollment.schoolClass', 'latestEnrollment.section', 'guardian', 'house'])
                ->orderBy('first_name')
                ->get();
        }

        return collect();
    }

    /** Linked HR Staff record (if set via staff.user_id). */
    public function staff()
    {
        return $this->hasOne(Staff::class, 'user_id');
    }

    /**
     * Resolves this user's Staff faculty profile: prefers staff.user_id, and falls back
     * to a case-insensitive email match in the same school when user_id wasn't linked yet.
     */
    public function staffProfile(): ?Staff
    {
        if ($this->relationLoaded('staff') && $this->staff) {
            return $this->staff;
        }

        $byUserId = Staff::where('user_id', $this->id)->first();
        if ($byUserId) {
            $this->setRelation('staff', $byUserId);

            return $byUserId;
        }

        if (!$this->email) {
            return null;
        }

        $byEmail = Staff::where('school_id', $this->school_id ?? 1)
            ->whereRaw('LOWER(email) = ?', [strtolower(trim($this->email))])
            ->first();

        if ($byEmail) {
            $this->setRelation('staff', $byEmail);
        }

        return $byEmail;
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
