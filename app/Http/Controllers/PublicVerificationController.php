<?php

namespace App\Http\Controllers;

use App\Models\Challan;
use App\Models\MedicalAssessment;
use App\Models\MedicalRequest;
use App\Services\BankService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicVerificationController extends Controller
{
    /**
     * Publicly verify a Medical Fitness Certificate (QR code / Verification Code / Certificate No.)
     * or a 1Link 1Bill PSID (Medical Request or Traffic Challan).
     */
    public function show(Request $request, ?string $code = null)
    {
        $rawQuery = trim((string) ($code ?? $request->query('code', '')));
        $cleanQuery = preg_replace('/\s+/', '', $rawQuery);

        $result = null;

        if ($cleanQuery !== '') {
            $result = $this->lookupRecord($cleanQuery);
        }

        return view('public.verify', [
            'query' => $rawQuery,
            'searched' => $cleanQuery !== '',
            'result' => $result,
        ]);
    }

    /**
     * Resolve verification query against Medical Certificates, Medical PSIDs, and Traffic Challan PSIDs.
     */
    protected function lookupRecord(string $cleanQuery): ?array
    {
        $upper = strtoupper($cleanQuery);

        // 1. Lookup by Medical Assessment Verification Code (WCMS-XXXX-XXXX) or Certificate Number (MFC-...)
        $assessment = MedicalAssessment::query()
            ->whereRaw('UPPER(verification_code) = ?', [$upper])
            ->orWhereRaw('UPPER(certificate_number) = ?', [$upper])
            ->first();

        if ($assessment) {
            $medReq = MedicalRequest::withoutGlobalScope('jurisdiction')
                ->with([
                    'citizen',
                    'doctorActionBy',
                    'assessment',
                    'medicalCenter' => fn ($q) => $q->withoutGlobalScope('jurisdiction')->with([
                        'circle' => fn ($cq) => $cq->withoutGlobalScope('jurisdiction')->with([
                            'city' => fn ($ctq) => $ctq->withoutGlobalScope('jurisdiction'),
                        ]),
                    ]),
                ])
                ->find($assessment->medical_request_id);

            if ($medReq) {
                return $this->formatMedicalResult($medReq, $assessment);
            }
        }

        // 2. Build candidate PSIDs if numeric (supports 12-digit core and 24-digit 1Bill numbers)
        $digitsOnly = preg_replace('/\D/', '', $cleanQuery);
        if ($digitsOnly !== '' && strlen($digitsOnly) >= 10) {
            $normalized = BankService::normalizePsid($digitsOnly);
            $candidates = array_values(array_unique(array_merge(
                [$digitsOnly, $normalized],
                array_map(fn (string $p) => $p . $normalized, BankService::getAllBankPrefixes())
            )));

            // 2a. Medical Request PSID
            $medReq = MedicalRequest::withoutGlobalScope('jurisdiction')
                ->with([
                    'citizen',
                    'doctorActionBy',
                    'assessment',
                    'medicalCenter' => fn ($q) => $q->withoutGlobalScope('jurisdiction')->with([
                        'circle' => fn ($cq) => $cq->withoutGlobalScope('jurisdiction')->with([
                            'city' => fn ($ctq) => $ctq->withoutGlobalScope('jurisdiction'),
                        ]),
                    ]),
                ])
                ->whereIn('psid', $candidates)
                ->first();

            if ($medReq) {
                return $this->formatMedicalResult($medReq, $medReq->assessment);
            }

            // 2b. Traffic Challan PSID
            $challan = Challan::with(['dumpingPoint', 'pickUpPoint'])
                ->whereIn('psid', $candidates)
                ->first();

            if ($challan) {
                return [
                    'type' => 'challan',
                    'title' => 'Traffic Violation E-Challan',
                    'authentic' => true,
                    'status' => strtoupper($challan->payment_status ?? $challan->status ?? 'PENDING'),
                    'status_badge' => $challan->payment_status === 'paid' ? 'success' : 'warning',
                    'reference_no' => 'CH-' . str_pad((string) $challan->id, 6, '0', STR_PAD_LEFT),
                    'psid' => $challan->psid,
                    'holder_name' => Str::title($challan->violator_name ?? 'Vehicle Owner'),
                    'masked_cnic' => self::maskCnic($challan->violator_cnic),
                    'vehicle' => strtoupper(($challan->vehicle_number ?? 'N/A') . ' (' . ($challan->vehicle_type ?? 'Vehicle') . ')'),
                    'violation' => $challan->violation_name ?? 'Traffic Violation',
                    'amount' => number_format((float) $challan->fine_amount, 2),
                    'payment_status' => strtoupper($challan->payment_status ?? 'unpaid'),
                    'location' => $challan->dumpingPoint?->name ?? $challan->pickUpPoint?->name ?? 'City Traffic Police',
                    'issued_at' => $challan->created_at?->format('d M Y, h:i A') ?? 'N/A',
                    'released_at' => $challan->released_at?->format('d M Y, h:i A'),
                ];
            }
        }

        return null;
    }

    protected function formatMedicalResult(MedicalRequest $medReq, ?MedicalAssessment $assessment): array
    {
        $examStatus = strtolower((string) $medReq->status);
        $statusLabel = match ($examStatus) {
            'passed' => 'PASSED (MEDICALLY FIT)',
            'failed' => 'FAILED (MEDICALLY UNFIT)',
            default => 'PENDING DOCTOR EXAMINATION',
        };
        $statusBadge = match ($examStatus) {
            'passed' => 'success',
            'failed' => 'danger',
            default => 'warning',
        };

        $centerName = $medReq->medicalCenter?->name ?? 'Authorized Medical Center';
        $cityName = $medReq->medicalCenter?->circle?->city?->name;

        return [
            'type' => 'medical',
            'title' => $examStatus === 'passed'
                ? 'Driving License Medical Fitness Certificate'
                : 'Citizen Medical Examination Record',
            'authentic' => true,
            'status' => $statusLabel,
            'status_badge' => $statusBadge,
            'certificate_number' => $assessment?->certificate_number,
            'verification_code' => $assessment?->verification_code,
            'psid' => $medReq->psid,
            'holder_name' => Str::title($medReq->citizen?->full_name ?? 'N/A'),
            'father_name' => Str::title($medReq->citizen?->father_name ?? 'N/A'),
            'masked_cnic' => self::maskCnic($medReq->citizen?->cnic),
            'amount' => number_format((float) $medReq->amount, 2),
            'payment_status' => strtoupper($medReq->payment_status ?? 'unpaid'),
            'center' => $cityName ? "{$centerName}, {$cityName}" : $centerName,
            'doctor_name' => $medReq->doctorActionBy ? Str::title($medReq->doctorActionBy->name) : null,
            'examined_at' => $medReq->doctor_action_at?->format('d M Y, h:i A'),
            'issued_at' => $medReq->created_at?->format('d M Y, h:i A') ?? 'N/A',
            'blood_group' => $assessment?->blood_group,
            'glasses_required' => $assessment ? (bool) $assessment->glasses_required : null,
        ];
    }

    /**
     * Mask CNIC digits to protect citizen privacy on public lookup (e.g., 33100-*****67-1).
     */
    public static function maskCnic(?string $cnic): string
    {
        $digits = preg_replace('/\D/', '', (string) $cnic);
        if (strlen($digits) !== 13) {
            return 'Protected';
        }

        return substr($digits, 0, 5) . '-*****' . substr($digits, 10, 2) . '-' . substr($digits, 12, 1);
    }
}
