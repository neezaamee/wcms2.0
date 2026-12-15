<?php

namespace Tests\Feature;

use App\Models\Challan;
use App\Models\Circle;
use App\Models\Citizen;
use App\Models\City;
use App\Models\DumpingPoint;
use App\Models\MedicalAssessment;
use App\Models\MedicalCenter;
use App\Models\MedicalRequest;
use App\Models\PickUpPoint;
use App\Models\Province;
use App\Models\Staff;
use App\Models\StaffPosting;
use App\Models\User;
use App\Models\Warning;
use App\Services\BankService;
use App\Services\QrCodeService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ViolationTypeAndFeeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3ClinicalQrAndDashboardsTest extends TestCase
{
    use RefreshDatabase;

    protected Province $province;
    protected City $city;
    protected Circle $circle;
    protected MedicalCenter $center;
    protected DumpingPoint $dumpingPoint;
    protected PickUpPoint $pickUpPoint;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ViolationTypeAndFeeSeeder::class);

        $this->province = Province::create(['name' => 'Punjab', 'slug' => 'punjab']);
        $this->city = City::create([
            'province_id' => $this->province->id,
            'name' => 'Faisalabad',
            'slug' => 'faisalabad',
            'is_active' => true,
        ]);
        $this->circle = Circle::create([
            'city_id' => $this->city->id,
            'name' => 'Civil Lines',
            'slug' => 'civil-lines',
        ]);
        $this->center = MedicalCenter::create([
            'name' => 'Central Traffic Medical Center',
            'location' => 'Civil Lines',
            'circle_id' => $this->circle->id,
        ]);
        $this->dumpingPoint = DumpingPoint::create([
            'name' => 'Central Impound Yard',
            'location' => 'Mall Road',
            'circle_id' => $this->circle->id,
        ]);
        $this->pickUpPoint = PickUpPoint::create([
            'dumping_point_id' => $this->dumpingPoint->id,
            'name' => 'Clock Tower Chowk',
            'location' => 'Bazaar 1',
            'is_active' => true,
        ]);
    }

    public function test_qr_code_service_generates_valid_svg_and_data_uri(): void
    {
        $svg = QrCodeService::getSvg('https://wcms.test/verify/WCMS-ABCD-1234', 128);
        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('<rect', $svg);

        $uri = QrCodeService::getDataUri('https://wcms.test/verify/WCMS-ABCD-1234', 128);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $uri);
    }

    public function test_doctor_records_clinical_vitals_and_generates_qr_certificate_and_pdf(): void
    {
        $doctor = User::factory()->create(['name' => 'dr. ahmad khan']);
        $doctor->assignRole('doctor');

        $staff = Staff::create([
            'user_id' => $doctor->id,
            'first_name' => 'Ahmad',
            'cnic' => '3310011112221',
            'status' => 'active',
        ]);
        StaffPosting::create([
            'staff_id' => $staff->id,
            'medical_center_id' => $this->center->id,
            'start_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        $citizen = Citizen::create([
            'full_name' => 'muhammad bilal',
            'father_name' => 'abdul sattar',
            'gender' => 'male',
            'cnic' => '3310055566641',
            'phone' => '03001234567',
        ]);

        $medReq = MedicalRequest::create([
            'citizen_id' => $citizen->id,
            'medical_center_id' => $this->center->id,
            'status' => 'pending',
            'payment_status' => 'paid',
            'psid' => BankService::generatePsid('MEDICAL', 200, $this->city->id),
            'amount' => 200,
            'created_by' => $doctor->id,
        ]);

        // Unpassed request cannot open certificate yet
        $blockedResp = $this->actingAs($doctor)
            ->get(route('medical-requests.certificate', $medReq->id));
        $blockedResp->assertRedirect(route('medical-requests.show', $medReq->id));

        // Doctor submits clinical vitals and passes examination
        $updateResp = $this->actingAs($doctor)
            ->from(route('medical-requests.show', $medReq->id))
            ->put(route('medical-requests.update', $medReq->id), [
                'action' => 'passed',
                'vision_left' => '6/9',
                'vision_right' => '6/6',
                'glasses_required' => '1',
                'color_vision' => 'normal',
                'hearing' => 'normal',
                'blood_pressure' => '118/76',
                'blood_group' => 'O+',
                'physical_deformity' => '0',
                'remarks' => 'Fit to drive with corrective glasses.',
            ]);

        $updateResp->assertRedirect(route('medical-requests.show', $medReq->id));

        $medReq->refresh();
        $this->assertEquals('passed', $medReq->status);

        $assessment = MedicalAssessment::where('medical_request_id', $medReq->id)->first();
        $this->assertNotNull($assessment);
        $this->assertStringStartsWith('MFC-', (string) $assessment->certificate_number);
        $this->assertStringStartsWith('WCMS-', (string) $assessment->verification_code);
        $this->assertEquals('6/9', $assessment->vision_left);
        $this->assertTrue($assessment->glasses_required);
        $this->assertEquals('O+', $assessment->blood_group);

        // Details page displays clinical vitals & certificate actions
        $showResp = $this->actingAs($doctor)->get(route('medical-requests.show', $medReq->id));
        $showResp->assertOk();
        $showResp->assertSee($assessment->certificate_number);
        $showResp->assertSee('Fit to drive with corrective glasses.');

        // Browser certificate view renders 200 OK with QR code
        $certResp = $this->actingAs($doctor)->get(route('medical-requests.certificate', $medReq->id));
        $certResp->assertOk();
        $certResp->assertSee($assessment->certificate_number);
        $certResp->assertSee($assessment->verification_code);
        $certResp->assertSee('data:image/svg+xml;base64,', false);

        // PDF certificate download returns valid PDF binary
        $pdfResp = $this->actingAs($doctor)->get(route('medical-requests.certificate.download', $medReq->id));
        $pdfResp->assertOk();
        $this->assertStringContainsString('pdf', strtolower((string) $pdfResp->headers->get('Content-Type')));
    }

    public function test_public_verification_portal_verifies_certificate_and_psids_with_masked_cnic(): void
    {
        $citizen = Citizen::create([
            'full_name' => 'usman tariq',
            'father_name' => 'tariq mehmood',
            'gender' => 'male',
            'cnic' => '3310098765431',
            'phone' => '03219876543',
        ]);

        $psid = BankService::generatePsid('MEDICAL', 200, $this->city->id);
        $medReq = MedicalRequest::create([
            'citizen_id' => $citizen->id,
            'medical_center_id' => $this->center->id,
            'status' => 'passed',
            'payment_status' => 'paid',
            'psid' => $psid,
            'amount' => 200,
            'doctor_action_at' => now(),
        ]);

        $assessment = MedicalAssessment::create([
            'medical_request_id' => $medReq->id,
            'certificate_number' => MedicalAssessment::generateCertificateNumber($medReq->id),
            'vision_left' => '6/6',
            'vision_right' => '6/6',
            'glasses_required' => false,
            'blood_group' => 'B+',
            'assessed_at' => now(),
        ]);

        // 1. Verify by QR Verification Code as unauthenticated guest
        $resp = $this->get(route('public.verify', $assessment->verification_code));
        $resp->assertOk();
        $resp->assertSee('VERIFIED OFFICIAL RECORD');
        $resp->assertSee('Usman Tariq');
        $resp->assertSee('33100-*****43-1');
        $resp->assertDontSee('3310098765431');

        // 2. Verify by Medical PSID via query string
        $psidResp = $this->get(route('public.verify', ['code' => $psid]));
        $psidResp->assertOk();
        $psidResp->assertSee('VERIFIED OFFICIAL RECORD');
        $psidResp->assertSee($assessment->certificate_number);

        // 3. Verify Traffic Challan PSID
        $officer = User::factory()->create();
        $challanPsid = BankService::generatePsid('TRAFFIC_CAR', 2000, $this->city->id);
        Challan::create([
            'officer_id' => $officer->id,
            'dumping_point_id' => $this->dumpingPoint->id,
            'pick_up_point_id' => $this->pickUpPoint->id,
            'violator_name' => 'kashif raza',
            'violator_cnic' => '3310077788891',
            'violator_mobile' => '03007778889',
            'vehicle_type' => 'car',
            'vehicle_number' => 'FSD-2026',
            'violation_name' => 'Wrong Parking',
            'fine_amount' => 2000,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'psid' => $challanPsid,
        ]);

        $challanResp = $this->get(route('public.verify', ['code' => $challanPsid]));
        $challanResp->assertOk();
        $challanResp->assertSee('Traffic Violation E-Challan');
        $challanResp->assertSee('FSD-2026');
        $challanResp->assertSee('33100-*****89-1');
        $challanResp->assertDontSee('3310077788891');

        // 4. Unknown code returns not-found message cleanly
        $notFound = $this->get(route('public.verify', 'WCMS-0000-NONE'));
        $notFound->assertOk();
        $notFound->assertSee('No Matching Official Record Found');
    }

    public function test_upgraded_phase3_role_dashboards_render_without_errors(): void
    {
        // Seed sample city data so table rows (including CTO recent requests!) actually render
        $citizen = Citizen::create([
            'full_name' => 'adeel akram',
            'father_name' => 'akram',
            'gender' => 'male',
            'cnic' => '3310044433321',
            'phone' => '03004443332',
        ]);

        MedicalRequest::create([
            'citizen_id' => $citizen->id,
            'medical_center_id' => $this->center->id,
            'status' => 'pending',
            'payment_status' => 'paid',
            'psid' => BankService::generatePsid('MEDICAL', 200, $this->city->id),
            'amount' => 200,
        ]);

        // 1. CTO with active city posting
        $cto = User::factory()->create();
        $cto->assignRole('cto');
        $ctoStaff = Staff::create(['user_id' => $cto->id, 'first_name' => 'CTO', 'cnic' => '3310000000101', 'status' => 'active']);
        StaffPosting::create(['staff_id' => $ctoStaff->id, 'city_id' => $this->city->id, 'start_date' => now()->toDateString(), 'status' => 'active']);

        $this->actingAs($cto)->get(route('dashboard'))->assertOk()->assertSee('Adeel Akram');

        // 2. Lifter Challan Officer
        $lifter = User::factory()->create();
        $lifter->assignRole('lifter_challan_officer');
        Challan::create([
            'officer_id' => $lifter->id,
            'dumping_point_id' => $this->dumpingPoint->id,
            'pick_up_point_id' => $this->pickUpPoint->id,
            'violator_name' => 'hamza ali',
            'violator_cnic' => '3310012312312',
            'violator_mobile' => '03001231231',
            'vehicle_type' => 'bike',
            'vehicle_number' => 'FDL-9911',
            'violation_name' => 'No Parking',
            'fine_amount' => 300,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'psid' => BankService::generatePsid('TRAFFIC_BIKE', 300, $this->city->id),
        ]);
        $this->actingAs($lifter)->get(route('dashboard'))->assertOk()->assertSee('FDL-9911');

        // 3. Warning Officer
        $warner = User::factory()->create();
        $warner->assignRole('warning_officer');
        Warning::create([
            'officer_id' => $warner->id,
            'circle_id' => $this->circle->id,
            'violator_name' => 'salman butt',
            'violator_cnic' => '3310065465465',
            'violator_mobile' => '03006546546',
            'vehicle_type' => 'bike',
            'vehicle_number' => 'FDN-1122',
            'violation_name' => 'Helmet Missing',
            'location' => 'D-Ground',
        ]);
        $this->actingAs($warner)->get(route('dashboard'))->assertOk()->assertSee('Salman Butt');

        // 4. Duty Officer with Dumping Point posting
        $duty = User::factory()->create();
        $duty->assignRole('duty_officer');
        $dutyStaff = Staff::create(['user_id' => $duty->id, 'first_name' => 'Duty', 'cnic' => '3310000000104', 'status' => 'active']);
        StaffPosting::create(['staff_id' => $dutyStaff->id, 'dumping_point_id' => $this->dumpingPoint->id, 'start_date' => now()->toDateString(), 'status' => 'active']);
        $this->actingAs($duty)->get(route('dashboard'))->assertOk()->assertSee('Released Today');

        // 5. Executive (IG), Supervisory (Circle Officer), and DEO roles
        foreach (['ig', 'circle_officer', 'deo'] as $roleName) {
            $u = User::factory()->create();
            $u->assignRole($roleName);
            $this->actingAs($u)->get(route('dashboard'))->assertOk();
        }
    }
}
