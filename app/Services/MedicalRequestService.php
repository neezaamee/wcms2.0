<?php

namespace App\Services;

use App\Models\FeeSchedule;
use App\Models\MedicalCenter;
use App\Models\MedicalRequest;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class MedicalRequestService
{
    /**
     * Create a medical request with same-day duplicate guard, atomic lock, and dynamic fee schedule.
     *
     * @return array{duplicate: bool, record: MedicalRequest}
     */
    public function createForCitizen(int $citizenId, int $medicalCenterId, User $actor): array
    {
        $lock = Cache::lock("medical_request_create_{$citizenId}_{$medicalCenterId}", 10);

        return $lock->block(5, function () use ($citizenId, $medicalCenterId, $actor) {
            $recentDuplicate = MedicalRequest::where('citizen_id', $citizenId)
                ->where('medical_center_id', $medicalCenterId)
                ->where('status', 'pending')
                ->where('payment_status', 'unpaid')
                ->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()])
                ->latest()
                ->first();

            if ($recentDuplicate) {
                return ['duplicate' => true, 'record' => $recentDuplicate];
            }

            $center = MedicalCenter::with('circle')->find($medicalCenterId);
            $cityId = $center?->circle?->city_id;

            $medicalFee = FeeSchedule::getActiveAmount('MEDICAL', (float) config('fees.medical', 200));
            $psid = BankService::generatePsid('MEDICAL', $medicalFee, $cityId);

            while (MedicalRequest::where('psid', $psid)->exists()) {
                $psid = BankService::generatePsid('MEDICAL', $medicalFee, $cityId);
            }

            $created = MedicalRequest::create([
                'citizen_id' => $citizenId,
                'medical_center_id' => $medicalCenterId,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'psid' => $psid,
                'amount' => $medicalFee,
                'created_by' => $actor->id,
            ]);

            CitizenNotificationDispatcher::notifyMedicalPsidIssued($created);

            return ['duplicate' => false, 'record' => $created];
        });
    }

    /**
     * Update medical examination status for Doctor (pending -> passed/failed)
     * or Super Admin override (finalized -> passed/failed with mandatory audit reason).
     *
     * @return array{ok: bool, message: string, override: bool}
     */
    public function updateExamStatus(
        MedicalRequest $medicalRequest,
        string $newStatus,
        User $actor,
        ?string $reason = null,
        ?string $ip = null,
        array $clinicalData = []
    ): array {
        if ($medicalRequest->payment_status !== 'paid') {
            return ['ok' => false, 'message' => 'Cannot action unpaid requests.', 'override' => false];
        }

        $oldStatus = $medicalRequest->status;
        if ($oldStatus === $newStatus && empty($clinicalData)) {
            return ['ok' => false, 'message' => "Medical request is already marked as {$newStatus}.", 'override' => false];
        }

        $isSuperAdmin = $actor->hasRole('super_admin');
        $isOverride = $oldStatus !== 'pending';

        if ($isOverride && ! $isSuperAdmin) {
            return [
                'ok' => false,
                'message' => 'Only Super Admin can modify an already finalized examination status.',
                'override' => false,
            ];
        }

        if ($isSuperAdmin && $isOverride) {
            $originalDoctorId = $medicalRequest->doctor_action_by;

            $medicalRequest->update([
                'status' => $newStatus,
                'doctor_action_by' => $originalDoctorId ?? $actor->id,
                'doctor_action_at' => $medicalRequest->doctor_action_at ?? now(),
            ]);

            $this->syncAssessment($medicalRequest, $newStatus, $originalDoctorId ?? $actor->id, $clinicalData);

            activity()
                ->causedBy($actor)
                ->performedOn($medicalRequest)
                ->withProperties([
                    'psid' => $medicalRequest->psid,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'reason' => trim((string) $reason),
                    'original_doctor_id' => $originalDoctorId,
                    'ip' => $ip,
                ])
                ->log("Super Admin changed medical status from {$oldStatus} to {$newStatus}");

            CitizenNotificationDispatcher::notifyMedicalExamResult($medicalRequest->fresh(['citizen.user', 'assessment']));

            return [
                'ok' => true,
                'message' => "Medical status updated from {$oldStatus} to {$newStatus} and recorded in the audit log.",
                'override' => true,
            ];
        }

        $medicalRequest->update([
            'status' => $newStatus,
            'doctor_action_by' => $actor->id,
            'doctor_action_at' => now(),
        ]);

        $this->syncAssessment($medicalRequest, $newStatus, $actor->id, $clinicalData);

        CitizenNotificationDispatcher::notifyMedicalExamResult($medicalRequest->fresh(['citizen.user', 'assessment']));

        return ['ok' => true, 'message' => 'Request updated successfully.', 'override' => false];
    }

    protected function syncAssessment(
        MedicalRequest $medicalRequest,
        string $status,
        int $assessorId,
        array $clinicalData = []
    ): \App\Models\MedicalAssessment {
        $existing = \App\Models\MedicalAssessment::where('medical_request_id', $medicalRequest->id)->first();

        $certNumber = $existing?->certificate_number;
        if ($status === 'passed' && empty($certNumber)) {
            $certNumber = \App\Models\MedicalAssessment::generateCertificateNumber($medicalRequest->id);
        }

        $payload = [
            'certificate_number' => $certNumber,
            'vision_left' => $clinicalData['vision_left'] ?? ($existing?->vision_left ?? '6/6'),
            'vision_right' => $clinicalData['vision_right'] ?? ($existing?->vision_right ?? '6/6'),
            'glasses_required' => array_key_exists('glasses_required', $clinicalData)
                ? (bool) $clinicalData['glasses_required']
                : ($existing?->glasses_required ?? false),
            'color_vision' => $clinicalData['color_vision'] ?? ($existing?->color_vision ?? 'normal'),
            'hearing' => $clinicalData['hearing'] ?? ($existing?->hearing ?? 'normal'),
            'blood_pressure' => $clinicalData['blood_pressure'] ?? ($existing?->blood_pressure ?? '120/80'),
            'blood_group' => $clinicalData['blood_group'] ?? ($existing?->blood_group ?? null),
            'physical_deformity' => array_key_exists('physical_deformity', $clinicalData)
                ? (bool) $clinicalData['physical_deformity']
                : ($existing?->physical_deformity ?? false),
            'remarks' => $clinicalData['remarks'] ?? ($existing?->remarks ?? null),
            'assessed_by' => $existing?->assessed_by ?? $assessorId,
            'assessed_at' => $existing?->assessed_at ?? now(),
        ];

        return \App\Models\MedicalAssessment::updateOrCreate(
            ['medical_request_id' => $medicalRequest->id],
            $payload
        );
    }
}
