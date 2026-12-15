<?php

namespace Tests\Feature;

use App\Models\Challan;
use App\Models\Circle;
use App\Models\Citizen;
use App\Models\City;
use App\Models\DumpingPoint;
use App\Models\MedicalCenter;
use App\Models\MedicalRequest;
use App\Models\PaymentAuditLog;
use App\Models\PickUpPoint;
use App\Models\Province;
use App\Models\Staff;
use App\Models\StaffPosting;
use App\Models\User;
use App\Notifications\MedicalExamResultNotification;
use App\Notifications\MedicalPsidIssuedNotification;
use App\Notifications\PaymentConfirmedNotification;
use App\Services\BankService;
use App\Services\MedicalRequestService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ViolationTypeAndFeeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase4MobileApiNotificationsAndOpsTest extends TestCase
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
            'name' => 'Central Medical Center',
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
            'name' => 'Clock Tower',
            'location' => 'Main Chowk',
            'is_active' => true,
        ]);
    }

    public function test_api_v2_health_endpoint_reports_operational_status(): void
    {
        $response = $this->getJson('/api/v2/health');

        $response->assertOk()
            ->assertJson([
                'status' => 'ok',
                'app' => 'WCMS 2.0',
                'checks' => [
                    'database' => true,
                    'cache' => true,
                    'storage' => true,
                ],
            ]);
    }

    public function test_mobile_api_v2_auth_idempotent_challan_warning_and_deactivation_guard(): void
    {
        $officer = User::factory()->create([
            'email' => 'lifter1@ctpfsd.gop.pk',
            'cnic' => '3310011122233',
            'password' => Hash::make('Secret123!'),
            'is_department_user' => true,
            'is_active' => true,
        ]);
        $officer->assignRole('lifter_challan_officer');
        $officer->givePermissionTo('warnings:create');

        $staff = Staff::create([
            'user_id' => $officer->id,
            'first_name' => 'Lifter',
            'cnic' => '3310011122233',
            'status' => 'active',
        ]);
        StaffPosting::create([
            'staff_id' => $staff->id,
            'city_id' => $this->city->id,
            'circle_id' => $this->circle->id,
            'start_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        // 1. Login with CNIC via /api/v2/auth/login
        $loginResp = $this->postJson('/api/v2/auth/login', [
            'login' => '33100-1112223-3',
            'password' => 'Secret123!',
            'device_name' => 'Android-POS-01',
        ]);
        $loginResp->assertOk()->assertJsonStructure(['token', 'token_type', 'user']);
        $token = $loginResp->json('token');

        // 2. Reference catalog endpoints
        $this->withToken($token)->getJson('/api/v2/violations')
            ->assertOk()
            ->assertJsonStructure(['violations', 'fee_schedules']);

        $this->withToken($token)->getJson('/api/v2/dumping-points')
            ->assertOk()
            ->assertJsonCount(1, 'dumping_points');

        // 3. Issue idempotent Challan via /api/v2/challans
        $challanPayload = [
            'dumping_point_id' => $this->dumpingPoint->id,
            'pick_up_point_id' => $this->pickUpPoint->id,
            'violator_name' => 'Tariq Jamil',
            'violator_cnic' => '33100-4455667-1',
            'violator_mobile' => '0300-4455667',
            'vehicle_type' => 'bike',
            'vehicle_number' => 'fdl-7788',
            'violation_code' => 'BIKE-NO-HELMET',
            'client_reference' => 'MOB-CH-0001',
        ];

        $createResp = $this->withToken($token)->postJson('/api/v2/challans', $challanPayload);
        $createResp->assertCreated()
            ->assertJsonPath('duplicate', false)
            ->assertJsonPath('challan.vehicle_number', 'FDL-7788');
        $psid = $createResp->json('challan.psid');
        $this->assertEquals(24, strlen($psid));

        // Retry with same client_reference returns 200 duplicate=true with identical PSID
        $retryResp = $this->withToken($token)->postJson('/api/v2/challans', $challanPayload);
        $retryResp->assertOk()
            ->assertJsonPath('duplicate', true)
            ->assertJsonPath('challan.psid', $psid);
        $this->assertEquals(1, Challan::count());

        // 4. Issue idempotent Warning via /api/v2/warnings
        $warningPayload = [
            'violator_name' => 'Tariq Jamil',
            'violator_cnic' => '33100-4455667-1',
            'vehicle_type' => 'bike',
            'vehicle_number' => 'fdl-7788',
            'violation_name' => 'Lane Line Crossing',
            'client_reference' => 'MOB-WARN-0001',
        ];
        $this->withToken($token)->postJson('/api/v2/warnings', $warningPayload)
            ->assertCreated()
            ->assertJsonPath('duplicate', false);
        $this->withToken($token)->postJson('/api/v2/warnings', $warningPayload)
            ->assertOk()
            ->assertJsonPath('duplicate', true);

        // 5. Roadside vehicle lookup shows 1 challan + 1 warning
        $this->withToken($token)->getJson('/api/v2/challans/lookup?vehicle_number=FDL-7788')
            ->assertOk()
            ->assertJsonPath('summary.challans_count', 1)
            ->assertJsonPath('summary.warnings_count', 1);

        // 6. Deactivating officer revokes Sanctum access immediately (403)
        $officer->update(['is_active' => false]);
        auth()->forgetGuards();
        $this->withToken($token)->getJson('/api/v2/auth/me')->assertStatus(403);
    }

    public function test_queued_notifications_fire_for_psid_issuance_payment_and_exam_result(): void
    {
        Notification::fake();
        config([
            'bank.sandbox.callback_token' => 'test-1link-secret',
            'bank.security.ip_whitelist_enabled' => false,
            'bank.ip_whitelist_enabled' => false,
        ]);

        $citizenUser = User::factory()->create([
            'name' => 'Ali Raza',
            'cnic' => '3310088877761',
            'email_verified_at' => now(),
        ]);
        $citizenUser->assignRole('citizen');

        $citizen = Citizen::create([
            'user_id' => $citizenUser->id,
            'full_name' => 'Ali Raza',
            'father_name' => 'Raza',
            'gender' => 'male',
            'cnic' => '3310088877761',
            'phone' => '03008887776',
        ]);

        $doctor = User::factory()->create();
        $doctor->assignRole('doctor');

        // 1. PSID Issued Notification
        $service = app(MedicalRequestService::class);
        $created = $service->createForCitizen($citizen->id, $this->center->id, $citizenUser);
        $medReq = $created['record'];

        Notification::assertSentTo($citizenUser, MedicalPsidIssuedNotification::class, function ($n) use ($medReq) {
            return $n->psid === $medReq->psid;
        });

        // 2. 1Link Payment Callback dispatches PaymentConfirmedNotification + idempotent on retry
        $callbackPayload = [
            'consumer_number' => $medReq->psid,
            'transaction_id' => '1LINK-TXN-9001',
            'amount_paid' => 200,
        ];

        $this->withHeader('Authorization', 'Bearer test-1link-secret')
            ->postJson('/api/payment/callback', $callbackPayload)
            ->assertOk()
            ->assertJson(['status' => '00', 'message' => 'Payment Successful']);

        Notification::assertSentTo($citizenUser, PaymentConfirmedNotification::class);

        // Duplicate webhook retry with same transaction_id returns 00 Already Paid without double-inserting
        $this->withHeader('Authorization', 'Bearer test-1link-secret')
            ->postJson('/api/payment/callback', $callbackPayload)
            ->assertOk()
            ->assertJson(['status' => '00', 'message' => 'Already Paid']);

        // 3. Doctor Exam Completion dispatches MedicalExamResultNotification with Certificate No.
        $medReq->refresh();
        $service->updateExamStatus($medReq, 'passed', $doctor, null, '127.0.0.1', ['blood_group' => 'A+']);

        Notification::assertSentTo($citizenUser, MedicalExamResultNotification::class, function ($n) {
            return $n->status === 'passed' && str_starts_with((string) $n->certificateNumber, 'MFC-');
        });
    }

    public function test_1link_reconciliation_ui_and_csv_batch_auto_sync(): void
    {
        $accountant = User::factory()->create();
        $accountant->assignRole('accountant');

        $citizen = Citizen::create([
            'full_name' => 'Noman Shah',
            'father_name' => 'Shah',
            'gender' => 'male',
            'cnic' => '3310022233341',
            'phone' => '03002223334',
        ]);

        $paidReq = MedicalRequest::create([
            'citizen_id' => $citizen->id,
            'medical_center_id' => $this->center->id,
            'status' => 'pending',
            'payment_status' => 'paid',
            'psid' => BankService::generatePsid('MEDICAL', 200, $this->city->id),
            'amount' => 200,
        ]);

        $unpaidReq = MedicalRequest::create([
            'citizen_id' => $citizen->id,
            'medical_center_id' => $this->center->id,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'psid' => BankService::generatePsid('MEDICAL', 200, $this->city->id),
            'amount' => 200,
        ]);

        $mismatchReq = MedicalRequest::create([
            'citizen_id' => $citizen->id,
            'medical_center_id' => $this->center->id,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'psid' => BankService::generatePsid('MEDICAL', 200, $this->city->id),
            'amount' => 200,
        ]);

        // GET reconciliation page
        $this->actingAs($accountant)->get(route('payments.reconciliation'))->assertOk();

        // Upload CSV with header + 4 rows (matched, missing_locally -> reconciled_now, amount_mismatch, not_found)
        $csvContent = implode("\n", [
            'consumer_number,transaction_id,amount_paid',
            "{$paidReq->psid},TXN-MATCH-01,200.00",
            "{$unpaidReq->psid},TXN-SYNC-02,200.00",
            "{$mismatchReq->psid},TXN-DIFF-03,150.00",
            '111787477101199999999999,TXN-MISS-04,200.00',
        ]);

        $file = UploadedFile::fake()->createWithContent('1link_settlement.csv', $csvContent);

        $resp = $this->actingAs($accountant)->post(route('payments.reconciliation.csv'), [
            'settlement_file' => $file,
            'auto_sync' => '1',
        ]);

        $resp->assertOk();
        $resp->assertSee('Already Matched: 1');
        $resp->assertSee('Reconciled Now: 1');
        $resp->assertSee('Amount Mismatch: 1');
        $resp->assertSee('Not Found: 1');

        $this->assertEquals('paid', $unpaidReq->fresh()->payment_status);
        $this->assertEquals('unpaid', $mismatchReq->fresh()->payment_status);
        $this->assertTrue(PaymentAuditLog::where('action', 'reconcile')->exists());
    }

    public function test_scheduled_backup_command_runs_without_auth_and_prunes_expired_files(): void
    {
        Storage::fake('local');
        Storage::makeDirectory('backups');

        // Create an expired backup file and backdate its mtime to 35 days ago
        $expiredRel = 'backups/backup-expired-old.sql';
        Storage::put($expiredRel, '-- expired backup');
        touch(Storage::path($expiredRel), now()->subDays(35)->timestamp);

        $this->artisan('wcms:backup --prune-days=30')
            ->assertExitCode(0);

        $this->assertFalse(Storage::exists($expiredRel));

        $remaining = collect(Storage::files('backups'))
            ->filter(fn ($f) => str_ends_with($f, '.sql'));
        $this->assertCount(1, $remaining);
    }
}
