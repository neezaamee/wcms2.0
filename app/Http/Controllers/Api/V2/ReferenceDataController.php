<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\DumpingPoint;
use App\Models\FeeSchedule;
use App\Models\PickUpPoint;
use App\Models\ViolationType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferenceDataController extends Controller
{
    /**
     * Active violation catalog and fee schedules for offline-capable mobile officer app.
     * GET /api/v2/violations
     */
    public function violations(): JsonResponse
    {
        $violations = ViolationType::active()
            ->orderBy('vehicle_type')
            ->orderBy('title')
            ->get(['id', 'code', 'title', 'vehicle_type', 'default_fine']);

        $fees = [
            'MEDICAL' => FeeSchedule::getActiveAmount('MEDICAL', 200),
            'TRAFFIC_CAR' => FeeSchedule::getActiveAmount('TRAFFIC_CAR', 2000),
            'TRAFFIC_BIKE' => FeeSchedule::getActiveAmount('TRAFFIC_BIKE', 300),
            'TRAFFIC_OTHER' => FeeSchedule::getActiveAmount('TRAFFIC_OTHER', 1000),
        ];

        return response()->json([
            'violations' => $violations,
            'fee_schedules' => $fees,
        ]);
    }

    /**
     * List dumping points scoped to officer jurisdiction.
     * GET /api/v2/dumping-points
     */
    public function dumpingPoints(): JsonResponse
    {
        $points = DumpingPoint::with('circle:id,name,city_id')
            ->orderBy('name')
            ->get(['id', 'name', 'location', 'circle_id']);

        return response()->json([
            'dumping_points' => $points,
        ]);
    }

    /**
     * List active pick-up points, optionally filtered by dumping_point_id.
     * GET /api/v2/pick-up-points
     */
    public function pickUpPoints(Request $request): JsonResponse
    {
        $query = PickUpPoint::query()->where('is_active', true)->orderBy('name');

        if ($request->filled('dumping_point_id')) {
            $query->where('dumping_point_id', (int) $request->query('dumping_point_id'));
        }

        return response()->json([
            'pick_up_points' => $query->get(['id', 'dumping_point_id', 'name', 'location']),
        ]);
    }
}
