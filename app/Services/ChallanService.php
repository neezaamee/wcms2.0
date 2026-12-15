<?php

namespace App\Services;

use App\Models\Challan;
use App\Models\DumpingPoint;
use App\Models\FeeSchedule;
use App\Models\User;
use App\Models\ViolationType;
use Illuminate\Support\Facades\Cache;

class ChallanService
{
    /**
     * Issue a traffic challan with optional client_reference idempotency and 24-digit 1Bill PSID.
     *
     * @return array{duplicate: bool, challan: Challan}
     */
    public function issueChallan(array $payload, User $officer): array
    {
        $clientRef = ! empty($payload['client_reference']) ? trim((string) $payload['client_reference']) : null;

        $lockKey = $clientRef
            ? "challan_issue_ref_{$officer->id}_{$clientRef}"
            : "challan_issue_veh_{$officer->id}_" . strtoupper((string) ($payload['vehicle_number'] ?? ''));

        return Cache::lock($lockKey, 10)->block(5, function () use ($payload, $officer, $clientRef) {
            if ($clientRef !== null) {
                $existing = Challan::where('officer_id', $officer->id)
                    ->where('client_reference', $clientRef)
                    ->first();

                if ($existing) {
                    return ['duplicate' => true, 'challan' => $existing];
                }
            }

            $vehicleType = strtolower((string) $payload['vehicle_type']);
            $violationName = (string) ($payload['violation_name'] ?? 'Traffic Violation');
            $overrideFine = isset($payload['fine_amount']) ? (float) $payload['fine_amount'] : null;

            if (! empty($payload['violation_code'])) {
                $vType = ViolationType::active()->where('code', $payload['violation_code'])->first();
                if ($vType) {
                    $violationName = $vType->title;
                    $overrideFine = $overrideFine ?? (float) $vType->default_fine;
                }
            }

            $fineAmount = static::resolveFineAmount($vehicleType, $overrideFine);
            $headType = static::resolveHeadType($vehicleType);

            $dumpingPoint = DumpingPoint::withoutGlobalScope('jurisdiction')
                ->with(['circle' => fn ($q) => $q->withoutGlobalScope('jurisdiction')])
                ->find($payload['dumping_point_id']);

            $cityId = $dumpingPoint?->circle?->city_id;
            $psid = BankService::generatePsid($headType, $fineAmount, $cityId);

            while (Challan::withTrashed()->where('psid', $psid)->exists()) {
                $psid = BankService::generatePsid($headType, $fineAmount, $cityId);
            }

            $challan = Challan::create([
                'officer_id' => $officer->id,
                'dumping_point_id' => (int) $payload['dumping_point_id'],
                'pick_up_point_id' => (int) $payload['pick_up_point_id'],
                'violator_name' => trim((string) $payload['violator_name']),
                'violator_cnic' => preg_replace('/\D/', '', (string) $payload['violator_cnic']),
                'violator_mobile' => preg_replace('/\D/', '', (string) $payload['violator_mobile']),
                'vehicle_type' => $vehicleType,
                'vehicle_number' => strtoupper(trim((string) $payload['vehicle_number'])),
                'violation_name' => $violationName,
                'fine_amount' => $fineAmount,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'psid' => $psid,
                'client_reference' => $clientRef,
                'evidence_photo_path' => $payload['evidence_photo_path'] ?? null,
            ]);

            return ['duplicate' => false, 'challan' => $challan];
        });
    }
    /**
     * Resolve the 1Bill head type and active fee for a given vehicle type.
     */
    public static function resolveHeadType(string $vehicleType): string
    {
        return match (strtolower($vehicleType)) {
            'car' => 'TRAFFIC_CAR',
            'bike', 'motorcycle' => 'TRAFFIC_BIKE',
            default => 'TRAFFIC_OTHER',
        };
    }

    public static function resolveFineAmount(string $vehicleType, ?float $overrideAmount = null): float
    {
        if ($overrideAmount !== null && $overrideAmount > 0) {
            return $overrideAmount;
        }

        $headType = static::resolveHeadType($vehicleType);

        return FeeSchedule::getActiveAmount($headType, match ($headType) {
            'TRAFFIC_CAR' => (float) config('fees.traffic_car', 2000),
            'TRAFFIC_BIKE' => (float) config('fees.traffic_bike', 300),
            default => (float) config('fees.traffic_other', 1000),
        });
    }

    public function markPaid(Challan $challan, string $transactionId): Challan
    {
        $challan->update([
            'status' => 'paid',
            'payment_status' => 'paid',
            'transaction_id' => $transactionId,
        ]);

        return $challan->fresh();
    }

    public function releaseVehicle(Challan $challan, array $receiverData, ?int $staffId = null): Challan
    {
        $challan->update([
            'status' => 'released',
            'released_at' => now(),
            'released_by_staff_id' => $staffId,
            'receiver_name' => $receiverData['receiver_name'],
            'receiver_cnic' => $receiverData['receiver_cnic'],
            'receiver_father_name' => $receiverData['receiver_father_name'] ?? null,
        ]);

        return $challan->fresh();
    }
}
