<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IssuedCertificate extends Model
{
    use HasFactory;

    protected $table = 'issued_certificates';

    protected $guarded = [];

    protected $casts = [
        'issue_date' => 'date',
        'issued_at' => 'datetime',
        'revoked_at' => 'datetime',
        'extra_data' => 'array',
        'rendered_snapshot' => 'array',
        'print_count' => 'integer',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function template()
    {
        return $this->belongsTo(CertificateTemplate::class, 'template_id');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function revoker()
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'recipient_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'recipient_id');
    }
}
