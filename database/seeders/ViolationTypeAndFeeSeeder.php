<?php

namespace Database\Seeders;

use App\Models\FeeSchedule;
use App\Models\ViolationType;
use Illuminate\Database\Seeder;

class ViolationTypeAndFeeSeeder extends Seeder
{
    public function run(): void
    {
        $fees = [
            ['head_type' => 'MEDICAL', 'label' => 'Citizen Driving License Medical Fitness Fee', 'amount' => 200.00],
            ['head_type' => 'TRAFFIC_CAR', 'label' => 'Car / Four-Wheeler Base Fine', 'amount' => 2000.00],
            ['head_type' => 'TRAFFIC_BIKE', 'label' => 'Motorcycle Base Fine', 'amount' => 300.00],
            ['head_type' => 'TRAFFIC_OTHER', 'label' => 'Other Vehicle Base Fine', 'amount' => 1000.00],
        ];

        foreach ($fees as $fee) {
            FeeSchedule::firstOrCreate(
                ['head_type' => $fee['head_type'], 'effective_from' => '2026-01-01'],
                ['label' => $fee['label'], 'amount' => $fee['amount'], 'is_active' => true]
            );
        }

        $violations = [
            ['code' => 'CAR-NO-PARK', 'title' => 'Wrong / No Parking Zone (Car)', 'vehicle_type' => 'car', 'fine_amount' => 2000.00],
            ['code' => 'CAR-OBSTRUCT', 'title' => 'Obstructing Traffic Flow (Car)', 'vehicle_type' => 'car', 'fine_amount' => 2000.00],
            ['code' => 'BIKE-NO-HELMET', 'title' => 'Riding Without Helmet (Motorcycle)', 'vehicle_type' => 'bike', 'fine_amount' => 300.00],
            ['code' => 'BIKE-NO-PARK', 'title' => 'Wrong / No Parking Zone (Motorcycle)', 'vehicle_type' => 'bike', 'fine_amount' => 300.00],
            ['code' => 'OTHER-OBSTRUCT', 'title' => 'Unattended / Obstructing Vehicle', 'vehicle_type' => 'other', 'fine_amount' => 1000.00],
        ];

        foreach ($violations as $violation) {
            ViolationType::firstOrCreate(
                ['code' => $violation['code']],
                [
                    'title' => $violation['title'],
                    'vehicle_type' => $violation['vehicle_type'],
                    'fine_amount' => $violation['fine_amount'],
                    'is_active' => true,
                ]
            );
        }
    }
}
