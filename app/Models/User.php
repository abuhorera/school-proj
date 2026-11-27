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
}
