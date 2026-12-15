<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MedicalAssessment extends Model
{
    protected $fillable = [
        'medical_request_id',
        'certificate_number',
        'verification_code',
        'vision_left',
        'vision_right',
        'glasses_required',
        'color_vision',
        'hearing',
        'blood_pressure',
        'blood_group',
        'physical_deformity',
        'remarks',
        'assessed_by',
        'assessed_at',
    ];

    protected $casts = [
        'glasses_required' => 'boolean',
        'physical_deformity' => 'boolean',
        'assessed_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function (MedicalAssessment $assessment) {
            if (empty($assessment->verification_code)) {
                do {
                    $code = 'WCMS-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4));
                } while (static::where('verification_code', $code)->exists());

                $assessment->verification_code = $code;
            }
        });
    }

    public static function generateCertificateNumber(int $medicalRequestId): string
    {
        return 'MFC-' . now()->format('Ymd') . '-' . str_pad((string) $medicalRequestId, 5, '0', STR_PAD_LEFT);
    }

    public function medicalRequest()
    {
        return $this->belongsTo(MedicalRequest::class);
    }

    public function assessor()
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }
}
