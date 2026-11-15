<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AcademicSession extends Model
{
    use HasFactory;
    protected $guarded = [];

    /**
     * A new session is NOT current until something says so.
     *
     * The column's own default is `1` (see the create-schools migration), which meant every
     * session ever created was born current — that is how this database ended up with two.
     * SQLite cannot alter a column default without rebuilding the table, so the default is
     * corrected here for every write that goes through the model, and a partial unique index
     * backs it up at the database. Use makeCurrent() to switch the current session.
     */
    protected $attributes = [
        'is_current' => false,
    ];

    protected $casts = [
        'is_current' => 'boolean',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Makes this the one current session for its school, clearing the flag on every other.
     *
     * Only one session may be current: with two, currentId() picks the lower id and every
     * fee priced in the other one disappears from any screen that filters by the current
     * session. A partial unique index enforces this, so setting is_current directly on a
     * second session now fails at the database — use this instead.
     */
    public function makeCurrent(): static
    {
        static::query()
            ->where('school_id', $this->school_id)
            ->whereKeyNot($this->getKey())
            ->where('is_current', true)
            ->update(['is_current' => false]);

        if (!$this->is_current) {
            $this->forceFill(['is_current' => true])->save();
        }

        return $this;
    }

    /**
     * The id of the session marked current (is_current), else the newest one.
     * Replaces code that hard-coded session id 1 (BUGFIX_PLAN A4).
     */
    public static function currentId(): ?int
    {
        // Same choice as the Academics module (first session marked current), so
        // both modules agree even if bad data marks several sessions current.
        $id = static::where('is_current', true)->orderBy('id')->value('id')
            ?? static::orderByDesc('id')->value('id');

        return $id ? (int) $id : null;
    }

    /** Sessions wrongly marked current at the same time (should be at most one). */
    public static function extraCurrent(): \Illuminate\Support\Collection
    {
        $all = static::where('is_current', true)->orderBy('id')->get(['id', 'name']);

        return $all->count() > 1 ? $all : collect();
    }

    /** Name of the current session, e.g. "2026-27", or "—" when none exists. */
    public static function currentName(): string
    {
        return (string) (static::whereKey(static::currentId())->value('name') ?? '—');
    }

    /** True when the session's fees are closed (year-end done): no payments, new assignments or price changes. */
    public static function feesLocked(?int $id): bool
    {
        return $id && Schema::hasColumn('academic_sessions', 'fees_locked_at')
            && static::whereKey($id)->whereNotNull('fees_locked_at')->exists();
    }

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class, 'session_id');
    }

    public function students()
    {
        return $this->hasManyThrough(Student::class, StudentEnrollment::class, 'session_id', 'id', 'id', 'student_id');
    }
}

