<?php

namespace Tests\Feature;

use App\Models\Circle;
use App\Models\Citizen;
use App\Models\City;
use App\Models\MedicalCenter;
use App\Models\Province;
use App\Models\Staff;
use App\Models\StaffPosting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class EnhancedProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_staff_profile_page_displays_posting_details_and_hides_danger_zone(): void
    {
        $province = Province::create(['name' => 'Punjab', 'slug' => 'punjab']);
        $city = City::create(['province_id' => $province->id, 'name' => 'Faisalabad', 'slug' => 'faisalabad', 'is_active' => true]);
        $circle = Circle::create(['city_id' => $city->id, 'name' => 'Civil Lines', 'slug' => 'civil-lines']);

        $center = new MedicalCenter();
        $center->name = 'DHQ Faisalabad Center';
        $center->location = 'Jail Road';
        $center->circle_id = $circle->id;
        $center->save();

        $doctor = User::factory()->create(['name' => 'dr. tariq mahmood']);
        $doctor->assignRole('doctor');

        $staff = Staff::create([
            'user_id' => $doctor->id,
            'first_name' => 'Tariq',
            'last_name' => 'Mahmood',
            'belt_no' => 'MED-102',
            'cnic' => '3310012349876',
            'phone' => '03001234567',
            'status' => 'active',
        ]);

        StaffPosting::create([
            'staff_id' => $staff->id,
            'medical_center_id' => $center->id,
            'start_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($doctor)->get(route('profile'));

        $response->assertStatus(200);
        $response->assertSee('Dr. Tariq Mahmood');
        $response->assertSee('DHQ Faisalabad Center');
        $response->assertSee('MED-102');
        $response->assertSee('Official &amp; Posting Details', false);
        $response->assertSee('Recent Account Activity');
        $response->assertSee('Account Protection');
        $response->assertDontSee('Danger Zone');
        $response->assertDontSee('Save Changes');
    }

    public function test_non_admin_cannot_update_profile_information_via_livewire(): void
    {
        $doctor = User::factory()->create(['name' => 'Original Name']);
        $doctor->assignRole('doctor');

        $this->actingAs($doctor);

        Volt::test('profile.update-profile-information-form')
            ->set('name', 'Hacked Name')
            ->call('updateProfileInformation')
            ->assertForbidden();

        $this->assertEquals('Original Name', $doctor->fresh()->name);
    }

    public function test_super_admin_can_view_and_update_profile_information(): void
    {
        $admin = User::factory()->create(['name' => 'Super Admin User']);
        $admin->assignRole('super_admin');

        // Even if a stray citizen record exists for this user_id, Super Admin must NEVER see Citizen Details
        Citizen::create([
            'user_id' => $admin->id,
            'full_name' => 'stray citizen record',
            'father_name' => 'father',
            'cnic' => '3310099988877',
            'phone' => '03001112222',
            'gender' => 'male',
        ]);

        $response = $this->actingAs($admin)->get(route('profile'));
        $response->assertStatus(200);
        $response->assertSee('Headquarters');
        $response->assertSee('Administrative Access');
        $response->assertSee('Full System Access');
        $response->assertSee('Manage Users');
        $response->assertSee('Save Changes');
        $response->assertDontSee('Citizen Details');

        $this->actingAs($admin);
        Volt::test('profile.update-profile-information-form')
            ->set('name', 'Updated Super Admin')
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $this->assertEquals('Updated Super Admin', $admin->fresh()->name);
    }

    public function test_citizen_profile_page_displays_citizen_details(): void
    {
        $user = User::factory()->create(['name' => 'bilal ahmed']);
        $user->assignRole('citizen');

        Citizen::create([
            'user_id' => $user->id,
            'full_name' => 'bilal ahmed',
            'father_name' => 'ahmed khan',
            'cnic' => '3310055554444',
            'phone' => '03009876543',
            'gender' => 'male',
        ]);

        $response = $this->actingAs($user)->get(route('profile'));

        $response->assertStatus(200);
        $response->assertSee('Citizen Details');
        $response->assertSee('Bilal Ahmed');
        $response->assertSee('Ahmed Khan');
        $response->assertSee('3310055554444');
    }
}
