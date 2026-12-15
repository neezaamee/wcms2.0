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

class MedicalAssistantAndRequestsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function createCenter(string $name = 'Center Alpha'): MedicalCenter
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

    private function createPostedStaffUser(string $name, string $role, MedicalCenter $center, string $cnic): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->assignRole($role);

        $staff = Staff::create([
            'user_id' => $user->id,
            'first_name' => $name,
            'cnic' => $cnic,
            'status' => 'active',
        ]);

        StaffPosting::create([
            'staff_id' => $staff->id,
            'medical_center_id' => $center->id,
            'start_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        return $user;
    }

    public function test_medical_requests_index_capitalizes_citizen_name_and_shows_doctor_column(): void
    {
        $center = $this->createCenter();
        $assistant = $this->createPostedStaffUser('assistant user', 'medical_assistant', $center, '3310011111111');
        $doctor = $this->createPostedStaffUser('dr. ahmed ali', 'doctor', $center, '3310022222222');

        $citizen = Citizen::create([
            'full_name' => 'muhammad bilal khan',
            'father_name' => 'aslam khan',
            'gender' => 'male',
            'cnic' => '3310033333333',
            'phone' => '03001234567',
        ]);

        MedicalRequest::create([
            'citizen_id' => $citizen->id,
            'medical_center_id' => $center->id,
            'psid' => '111787477101126001000011',
            'amount' => 500,
            'payment_status' => 'paid',
            'status' => 'passed',
            'doctor_action_by' => $doctor->id,
            'doctor_action_at' => now(),
            'created_by' => $assistant->id,
        ]);

        $response = $this->actingAs($assistant)->get(route('medical-requests.index'));

        $response->assertStatus(200);
        $response->assertSee('Doctor');
        $response->assertSee('Muhammad Bilal Khan');
        $response->assertSee('Dr. Ahmed Ali');
    }

    public function test_medical_assistant_dashboard_displays_same_center_today_doctor_stats(): void
    {
        $centerA = $this->createCenter('Center Alpha');
        $centerB = $this->createCenter('Center Beta');

        $assistant = $this->createPostedStaffUser('Assistant One', 'medical_assistant', $centerA, '3310044444444');
        $doctorA = $this->createPostedStaffUser('dr. sana tariq', 'doctor', $centerA, '3310055555555');
        $doctorB = $this->createPostedStaffUser('dr. other center', 'doctor', $centerB, '3310066666666');

        $citizen = Citizen::create([
            'full_name' => 'ayesha siddiqui',
            'father_name' => 'tariq siddiqui',
            'gender' => 'female',
            'cnic' => '3310077777777',
            'phone' => '03007654321',
        ]);

        $req1 = MedicalRequest::create([
            'citizen_id' => $citizen->id,
            'medical_center_id' => $centerA->id,
            'psid' => '111787477101126001000022',
            'amount' => 500,
            'payment_status' => 'paid',
            'status' => 'passed',
            'doctor_action_by' => $doctorA->id,
            'doctor_action_at' => now(),
            'created_by' => $assistant->id,
        ]);

        Payment::create([
            'medical_request_id' => $req1->id,
            'psid' => $req1->psid,
            'transaction_id' => 'TXN-TEST-001',
            'amount' => 500,
            'payment_method' => 'cash',
            'status' => 'success',
            'paid_at' => now(),
        ]);

        // Request at another center should NOT appear in Center Alpha's doctor stats
        MedicalRequest::create([
            'citizen_id' => $citizen->id,
            'medical_center_id' => $centerB->id,
            'psid' => '111787477101126001000033',
            'amount' => 500,
            'payment_status' => 'paid',
            'status' => 'passed',
            'doctor_action_by' => $doctorB->id,
            'doctor_action_at' => now(),
            'created_by' => $assistant->id,
        ]);

        $response = $this->actingAs($assistant)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Doctor Activity Today (Same Center)');
        $response->assertSee('Dr. Sana Tariq');
        $response->assertDontSee('Dr. Other Center');
        $response->assertSee('Ayesha Siddiqui');
        $response->assertSee('PKR 500');
    }

    public function test_duplicate_medical_request_within_same_day_is_prevented_while_next_day_reapply_is_allowed(): void
    {
        $center = $this->createCenter();
        $assistant = $this->createPostedStaffUser('Assistant Desk', 'medical_assistant', $center, '3310088888888');

        $payload = [
            'cnic' => '3310336325031',
            'full_name' => 'Ali Raza',
            'father_name' => 'Raza Hussain',
            'phone' => '03001112233',
            'gender' => 'male',
        ];

        // First submission
        $firstResponse = $this->actingAs($assistant)->post(route('medical-requests.store'), $payload);
        $firstResponse->assertRedirect();
        $this->assertEquals(1, MedicalRequest::count());

        // Second submission 10 minutes later on the same day (e.g. after internet outage) -> blocked
        $existing = MedicalRequest::first();
        $existing->created_at = now()->startOfDay()->addMinutes(5);
        $existing->save();

        $secondResponse = $this->actingAs($assistant)->post(route('medical-requests.store'), $payload);
        $secondResponse->assertRedirect(route('medical-requests.show', $existing->id));
        $this->assertEquals(1, MedicalRequest::count());

        // Simulate earlier request was created yesterday -> allowed today
        $existing->created_at = now()->subDay();
        $existing->save();

        $thirdResponse = $this->actingAs($assistant)->post(route('medical-requests.store'), $payload);
        $thirdResponse->assertRedirect();
        $this->assertEquals(2, MedicalRequest::count());
    }

    public function test_super_admin_can_override_finalized_medical_status_with_audit_log_and_doctor_cannot(): void
    {
        $center = $this->createCenter();
        $doctor = $this->createPostedStaffUser('Dr. Farhan', 'doctor', $center, '3310099911122');

        $superAdmin = User::factory()->create(['name' => 'Chief Super Admin']);
        $superAdmin->assignRole('super_admin');

        $citizen = Citizen::create([
            'full_name' => 'Kamran Akmal',
            'father_name' => 'Akmal Khan',
            'gender' => 'male',
            'cnic' => '3310099911133',
            'phone' => '03001119988',
        ]);

        $medicalRequest = MedicalRequest::create([
            'citizen_id' => $citizen->id,
            'medical_center_id' => $center->id,
            'psid' => '111787477101126001000888',
            'amount' => 200,
            'payment_status' => 'paid',
            'status' => 'passed',
            'doctor_action_by' => $doctor->id,
            'doctor_action_at' => now(),
            'created_by' => $doctor->id,
        ]);

        // Doctor cannot override already finalized status
        $this->actingAs($doctor)
            ->put(route('medical-requests.update', $medicalRequest->id), ['action' => 'failed'])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertEquals('passed', $medicalRequest->fresh()->status);

        // Super Admin override without reason fails validation
        $this->actingAs($superAdmin)
            ->put(route('medical-requests.update', $medicalRequest->id), ['action' => 'failed'])
            ->assertSessionHasErrors('reason');

        // Super Admin override with reason succeeds, preserves original doctor, and logs audit record
        $this->actingAs($superAdmin)
            ->put(route('medical-requests.update', $medicalRequest->id), [
                'action' => 'failed',
                'reason' => 'Doctor clicked Pass by mistake during eye test',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fresh = $medicalRequest->fresh();
        $this->assertEquals('failed', $fresh->status);
        $this->assertEquals($doctor->id, $fresh->doctor_action_by);

        $auditLog = \Spatie\Activitylog\Models\Activity::forSubject($fresh)
            ->where('description', 'Super Admin changed medical status from passed to failed')
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertEquals('Doctor clicked Pass by mistake during eye test', $auditLog->getExtraProperty('reason'));
        $this->assertEquals('passed', $auditLog->getExtraProperty('old_status'));
        $this->assertEquals('failed', $auditLog->getExtraProperty('new_status'));

        // Audit log renders on show page
        $this->actingAs($superAdmin)
            ->get(route('medical-requests.show', $fresh->id))
            ->assertStatus(200)
            ->assertSee('Status Override Log')
            ->assertSee('Doctor clicked Pass by mistake during eye test');
    }
}
