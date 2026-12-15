<?php

namespace App\Services;

use App\Models\Challan;
use App\Models\FeeSchedule;

class ChallanService
{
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
