<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Parental & Data Principal Consent Records under DPDP Act 2023 (Section 9) & GDPR (Article 8).
 */
class PrivacyConsent extends Model
{
    use HasFactory;

    public const STATUS_GRANTED = 'granted';
    public const STATUS_WITHDRAWN = 'withdrawn';
    public const STATUS_DECLINED = 'declined';

    public const PURPOSE_ACADEMIC = 'academic_progression';
    public const PURPOSE_EMERGENCY = 'emergency_medical';
    public const PURPOSE_TRANSPORT = 'transport_tracking';
    public const PURPOSE_MEDIA = 'media_publication';
    public const PURPOSE_BIOMETRIC = 'biometric_identity';
    public const PURPOSE_EDTECH = 'third_party_edtech';

    protected $fillable = [
        'school_id',
        'student_id',
        'guardian_id',
        'purpose_code',
        'purpose_title',
        'purpose_description',
        'is_mandatory',
        'status',
        'consent_version',
        'consented_at',
        'withdrawn_at',
        'ip_address',
        'verification_method',
        'notes',
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'consented_at' => 'datetime',
        'withdrawn_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function guardian()
    {
        return $this->belongsTo(Guardian::class);
    }

    public function isGranted(): bool
    {
        return $this->status === self::STATUS_GRANTED;
    }

    public function isMandatory(): bool
    {
        return (bool) $this->is_mandatory;
    }
}
