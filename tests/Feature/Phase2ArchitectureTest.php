<?php

namespace Tests\Feature;

use App\Models\Circle;
use App\Models\Citizen;
use App\Models\City;
use App\Models\FeeSchedule;
use App\Models\MedicalCenter;
use App\Models\MedicalRequest;
use App\Models\Province;
use App\Models\Staff;
use App\Models\StaffPosting;
use App\Models\User;
use App\Models\ViolationType;
use App\Services\ChallanService;
use App\Services\MedicalRequestService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ViolationTypeAndFeeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase2ArchitectureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ViolationTypeAndFeeSeeder::class);
    }

    public function test_fee_schedule_and_violation_types_seed_and_resolve_dynamically(): void
    {
        $this->assertEquals(200.00, FeeSchedule::getActiveAmount('MEDICAL'));
        $this->assertEquals(2000.00, FeeSchedule::getActiveAmount('TRAFFIC_CAR'));
        $this->assertEquals(300.00, FeeSchedule::getActiveAmount('TRAFFIC_BIKE'));
        $this->assertEquals(300.00, ChallanService::resolveFineAmount('bike'));

        $this->assertTrue(ViolationType::active()->where('code', 'BIKE-NO-HELMET')->exists());

        // Dynamic fee schedule override
        FeeSchedule::create([
            'head_type' => 'MEDICAL',
            'label' => 'Updated Medical Fee',
            'amount' => 350.00,
            'effective_from' => today(),
            'is_active' => true,
        ]);
        FeeSchedule::clearFeeCache('MEDICAL');

        $this->assertEquals(350.00, FeeSchedule::getActiveAmount('MEDICAL'));
    }

    public function test_medical_request_service_uses_dynamic_fee_and_prevents_same_day_duplicate(): void
    {
        FeeSchedule::create([
            'head_type' => 'MEDICAL',
            'label' => 'Revised Medical Fee',
            'amount' => 250.00,
            'effective_from' => today(),
            'is_active' => true,
        ]);
        FeeSchedule::clearFeeCache('MEDICAL');

        $province = Province::create(['name' => 'Punjab', 'slug' => 'punjab']);
        $city = City::create(['province_id' => $province->id, 'name' => 'Faisalabad', 'slug' => 'faisalabad', 'is_active' => true]);
        $circle = Circle::create(['city_id' => $city->id, 'name' => 'Civil Lines', 'slug' => 'civil-lines']);
        $center = MedicalCenter::create(['name' => 'DHQ Center', 'location' => 'Main', 'circle_id' => $circle->id]);

        $actor = User::factory()->create();
        $actor->assignRole('admin');

        $citizen = Citizen::create([
            'full_name' => 'Zain Ali',
            'father_name' => 'Ali',
            'gender' => 'male',
            'cnic' => '3310011223344',
            'phone' => '03001122334',
        ]);

        $service = app(MedicalRequestService::class);

        $first = $service->createForCitizen($citizen->id, $center->id, $actor);
        $this->assertFalse($first['duplicate']);
        $this->assertEquals(250.00, (float) $first['record']->amount);

        $second = $service->createForCitizen($citizen->id, $center->id, $actor);
        $this->assertTrue($second['duplicate']);
        $this->assertEquals($first['record']->id, $second['record']->id);
    }

    public function test_has_jurisdiction_memoizes_queries_within_single_request(): void
    {
        $province = Province::create(['name' => 'Punjab', 'slug' => 'punjab']);
        $city = City::create(['province_id' => $province->id, 'name' => 'Faisalabad', 'slug' => 'faisalabad', 'is_active' => true]);
        $circle = Circle::create(['city_id' => $city->id, 'name' => 'Civil Lines', 'slug' => 'civil-lines']);
        $center = MedicalCenter::create(['name' => 'Center 1', 'location' => 'Main', 'circle_id' => $circle->id]);

        $doctor = User::factory()->create();
        $doctor->assignRole('doctor');
        $staff = Staff::create([
            'user_id' => $doctor->id,
            'first_name' => 'Doctor',
            'cnic' => '3310099887766',
            'status' => 'active',
        ]);
        StaffPosting::create([
            'staff_id' => $staff->id,
            'medical_center_id' => $center->id,
            'start_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        $this->actingAs($doctor);
        MedicalRequest::clearJurisdictionCache();

        // First query resolves & memoizes jurisdiction
        MedicalRequest::count();

        // Second & third queries should NOT re-query staff or staff_postings
        DB::enableQueryLog();
        DB::flushQueryLog();
        MedicalRequest::count();
        MedicalRequest::count();
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();

        $this->assertStringNotContainsString('staff_postings', $queries);
    }
}
