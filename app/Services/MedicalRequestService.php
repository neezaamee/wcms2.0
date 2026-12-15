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
        ?string $ip = null
    ): array {
        if ($medicalRequest->payment_status !== 'paid') {
            return ['ok' => false, 'message' => 'Cannot action unpaid requests.', 'override' => false];
        }

        $oldStatus = $medicalRequest->status;
        if ($oldStatus === $newStatus) {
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

        return ['ok' => true, 'message' => 'Request updated successfully.', 'override' => false];
    }
}
