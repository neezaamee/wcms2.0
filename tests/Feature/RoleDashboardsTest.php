<?php

namespace Tests\Feature;

use App\Models\Circle;
use App\Models\Citizen;
use App\Models\City;
use App\Models\MedicalCenter;
use App\Models\MedicalRequest;
use App\Models\Payment;
use App\Models\Province;
use App\Models\Staff;
use App\Models\StaffPosting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleDashboardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function createCenter(string $name = 'Center Main'): MedicalCenter
    {
        $province = Province::firstOrCreate(['name' => 'Punjab'], ['slug' => 'punjab']);
        $city = City::firstOrCreate(
            ['name' => 'Faisalabad'],
            ['province_id' => $province->id, 'slug' => 'faisalabad', 'is_active' => true]
        );
        $circle = Circle::firstOrCreate(
            ['name' => 'Civil Lines'],
            ['city_id' => $city->id, 'slug' => 'civil-lines']
        );

        $center = new MedicalCenter();
        $center->name = $name;
        $center->location = 'Main Road';
        $center->circle_id = $circle->id;
        $center->save();

        return $center;
    }

    public function test_super_admin_dashboard_renders_system_overview(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');
        $this->createCenter('DHQ Medical Center');

        $response = $this->actingAs($superAdmin)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Medical Requests Today');
        $response->assertSee('Traffic Challans Today');
        $response->assertSee('Medical Centers Activity Today');
        $response->assertSee('DHQ Medical Center');
    }

    public function test_admin_dashboard_renders_center_queue_and_staff_metrics(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->createCenter('Allied Hospital Center');

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Medical Center Queue');
        $response->assertSee('Allied Hospital Center');
        $response->assertSee('Bounded Vehicles');
        $response->assertSee('Manage Staff Postings');
    }

    public function test_doctor_dashboard_renders_actionable_queue_and_personal_stats(): void
    {
        $center = $this->createCenter('Doctor Center');
        $doctor = User::factory()->create(['name' => 'Dr. Kamran']);
        $doctor->assignRole('doctor');

        $staff = Staff::create([
            'user_id' => $doctor->id,
            'first_name' => 'Kamran',
            'cnic' => '3310099999991',
            'status' => 'active',
        ]);

        StaffPosting::create([
            'staff_id' => $staff->id,
            'medical_center_id' => $center->id,
            'start_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        $citizen = Citizen::create([
            'full_name' => 'usman ghani',
            'father_name' => 'ghani',
            'gender' => 'male',
            'cnic' => '3310099999992',
            'phone' => '03001112233',
        ]);

        MedicalRequest::create([
            'citizen_id' => $citizen->id,
            'medical_center_id' => $center->id,
            'psid' => '111787477101126001000099',
            'amount' => 200,
            'payment_status' => 'paid',
            'status' => 'pending',
            'created_by' => $doctor->id,
        ]);

        $response = $this->actingAs($doctor)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Examined by Me Today');
        $response->assertSee('Ready for Examination (Paid Queue)');
        $response->assertSee('Usman Ghani');
    }

    public function test_accountant_dashboard_renders_revenue_and_method_breakdown(): void
    {
        $accountant = User::factory()->create();
        $accountant->assignRole('accountant');
        $center = $this->createCenter('Accountant Center');

        $staff = Staff::create([
            'user_id' => $accountant->id,
            'first_name' => 'Accountant',
            'cnic' => '3310099999990',
            'status' => 'active',
        ]);

        StaffPosting::create([
            'staff_id' => $staff->id,
            'city_id' => $center->circle->city_id,
            'start_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        $citizen = Citizen::create([
            'full_name' => 'Test Citizen',
            'father_name' => 'Father',
            'gender' => 'male',
            'cnic' => '3310099999993',
            'phone' => '03001112234',
        ]);

        $req = MedicalRequest::create([
            'citizen_id' => $citizen->id,
            'medical_center_id' => $center->id,
            'psid' => '111787477101126001000100',
            'amount' => 200,
            'payment_status' => 'paid',
            'status' => 'pending',
            'created_by' => $accountant->id,
        ]);

        Payment::create([
            'medical_request_id' => $req->id,
            'psid' => $req->psid,
            'transaction_id' => 'TXN-ACC-001',
            'amount' => 200,
            'payment_method' => 'bank_transfer',
            'status' => 'success',
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($accountant)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Today&#039;s Collection', false);
        $response->assertSee('Unpaid Receivables');
        $response->assertSee('This Month by Method');
        $response->assertSee('TXN-ACC-001');
        $response->assertSee('Bank Transfer');
    }
}
