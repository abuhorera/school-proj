<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;

class Student extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $guarded = [];

    /**
     * Exclude direct sensitive PII and raw national identity credentials from audit logs.
     */
    public array $auditExclude = ['national_id_number', 'bank_account_no'];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function portalUser()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function guardian()
    {
        return $this->hasOne(Guardian::class);
    }

    public function house()
    {
        return $this->belongsTo(StudentHouse::class, 'house_id');
    }

    public function category()
    {
        return $this->belongsTo(StudentCategory::class, 'category_id');
    }

    public function behaviors()
    {
        return $this->hasMany(StudentBehavior::class);
    }

    public function exitRecord()
    {
        return $this->hasOne(StudentExit::class);
    }

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    /** The elective subjects this student takes, one row per subject per session. */
    public function electives()
    {
        return $this->hasMany(StudentElective::class);
    }

    public function latestEnrollment()
    {
        return $this->hasOne(StudentEnrollment::class)->latestOfMany();
    }

    public function feeAllocations()
    {
        return $this->hasMany(StudentFeeAllocation::class);
    }

    public function feePayments()
    {
        return $this->hasMany(FeePayment::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function examMarks()
    {
        return $this->hasMany(ExamMark::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function class()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    protected $casts = [
        'dob' => 'date',
        'admission_date' => 'date',
        'custom_fields' => 'array',
        'opening_due_balance' => 'decimal:2',
        'anonymized_at' => 'datetime',
    ];

    public function privacyConsents()
    {
        return $this->hasMany(PrivacyConsent::class);
    }

    public function privacyGrievances()
    {
        return $this->hasMany(PrivacyGrievance::class);
    }

    public function isAnonymized(): bool
    {
        return $this->status === 'anonymized' || !is_null($this->anonymized_at);
    }

    /**
     * Field-level encryption at rest for National ID / Aadhaar.
     */
    public function setNationalIdNumberAttribute($value)
    {
        $this->attributes['national_id_number'] = $value ? Crypt::encryptString(trim($value)) : null;
    }

    public function getNationalIdNumberAttribute($value)
    {
        if (!$value) {
            return null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return $value;
        }
    }

    /**
     * Field-level encryption at rest for Bank Account Number.
     */
    public function setBankAccountNoAttribute($value)
    {
        $this->attributes['bank_account_no'] = $value ? Crypt::encryptString(trim($value)) : null;
    }

    public function getBankAccountNoAttribute($value)
    {
        if (!$value) {
            return null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return $value;
        }
    }

    public function documents()
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function leaveRequests()
    {
        return $this->hasMany(StudentLeaveRequest::class);
    }

    public function profileUpdateRequests()
    {
        return $this->hasMany(StudentProfileUpdateRequest::class);
    }

    public function getFullNameAttribute()
    {
        return collect([$this->first_name, $this->middle_name, $this->last_name])
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '')
            ->implode(' ');
    }

    /**
     * The columns are `admission_no`, `roll_no` and `dob`, but views across the Exams,
     * Assessments, CBC, Alumni and Compliance modules read `admission_number`,
     * `roll_number` and `date_of_birth`. Eloquent returns null for an attribute that is
     * neither a column nor an accessor, and it does so silently, so every one of those
     * reads resolved to null and the views printed their fallback instead of the record:
     * a blank admission number on a report card, the row position as a roll number in the
     * marks sheet, and a hardcoded date of birth on the printed card.
     *
     * These aliases make the recorded value the one that is read. They are read-only on
     * purpose: writes must go to the real column, so that `$student->update([...])` cannot
     * silently set an attribute that is never persisted.
     */
    public function getAdmissionNumberAttribute(): ?string
    {
        return $this->admission_no;
    }

    public function getRollNumberAttribute(): ?string
    {
        return $this->roll_no === null || $this->roll_no === '' ? null : (string) $this->roll_no;
    }

    public function getDateOfBirthAttribute()
    {
        return $this->dob;
    }

    /**
     * Masked National ID / Aadhaar Number (•••• •••• 1234) for privacy and compliance.
     */
    public function getMaskedNationalIdAttribute(): ?string
    {
        $id = preg_replace('/\D/', '', (string)$this->national_id_number);
        if (strlen($id) === 12) {
            return '•••• •••• ' . substr($id, -4);
        }
        return $this->national_id_number ? '•••• ' . substr($this->national_id_number, -4) : null;
    }

    /**
     * Masked Bank Account Number (••••••••465) for financial privacy.
     */
    public function getMaskedBankAccountAttribute(): ?string
    {
        $acct = (string)$this->bank_account_no;
        if (strlen($acct) >= 4) {
            return str_repeat('•', max(4, strlen($acct) - 4)) . substr($acct, -4);
        }
        return $acct ? '••••' : null;
    }

    /**
     * Associated user account for student portal.
     */
    public function user()
    {
        return $this->hasOne(User::class, 'email', 'student_email');
    }

    /**
     * Siblings sharing the same parent account or guardian contacts.
     */
    public function siblings()
    {
        if (!$this->guardian) {
            return collect();
        }

        $parentAccountId = $this->guardian->parent_account_id;
        $fatherPhone = $this->guardian->father_phone;
        $motherPhone = $this->guardian->mother_phone;

        return static::where('id', '!=', $this->id)
            ->whereHas('guardian', function ($q) use ($parentAccountId, $fatherPhone, $motherPhone) {
                if ($parentAccountId) {
                    $q->where('parent_account_id', $parentAccountId);
                } elseif ($fatherPhone) {
                    $q->where('father_phone', $fatherPhone);
                } elseif ($motherPhone) {
                    $q->where('mother_phone', $motherPhone);
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->get();
    }
}
