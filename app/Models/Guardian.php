<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Guardian extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function parentAccount()
    {
        return $this->belongsTo(User::class, 'parent_account_id');
    }

    /**
     * Find sibling guardians associated with the same parent account or primary phone.
     */
    public function siblingGuardians()
    {
        return static::where('id', '!=', $this->id)
            ->where(function ($q) {
                if ($this->parent_account_id) {
                    $q->where('parent_account_id', $this->parent_account_id);
                } elseif ($this->father_phone) {
                    $q->where('father_phone', $this->father_phone);
                } elseif ($this->mother_phone) {
                    $q->where('mother_phone', $this->mother_phone);
                } else {
                    $q->whereRaw('1 = 0');
                }
            });
    }

    /**
     * Synchronize shared parent details across all sibling guardian records.
     */
    public function syncSiblings(array $sharedAttributes): int
    {
        $allowed = [
            'father_phone', 'father_occupation', 'father_qualification',
            'mother_phone', 'mother_occupation', 'mother_qualification',
            'parent_email', 'emergency_contact_name', 'emergency_contact_phone',
            'guardian_address', 'address', 'parent_account_id'
        ];

        $dataToSync = array_intersect_key($sharedAttributes, array_flip($allowed));
        if (empty($dataToSync)) {
            return 0;
        }

        return $this->siblingGuardians()->update($dataToSync);
    }

    /**
     * Masked Father Aadhaar (•••• •••• 1234) for DPDP Act and RBI privacy compliance.
     */
    public function getMaskedFatherAadhaarAttribute(): ?string
    {
        $aadhaar = preg_replace('/\D/', '', (string)$this->father_aadhaar);
        if (strlen($aadhaar) === 12) {
            return '•••• •••• ' . substr($aadhaar, -4);
        }
        return $this->father_aadhaar ? '•••• ' . substr($this->father_aadhaar, -4) : null;
    }

    /**
     * Masked Mother Aadhaar (•••• •••• 1234) for DPDP Act and RBI privacy compliance.
     */
    public function getMaskedMotherAadhaarAttribute(): ?string
    {
        $aadhaar = preg_replace('/\D/', '', (string)$this->mother_aadhaar);
        if (strlen($aadhaar) === 12) {
            return '•••• •••• ' . substr($aadhaar, -4);
        }
        return $this->mother_aadhaar ? '•••• ' . substr($this->mother_aadhaar, -4) : null;
    }
}
