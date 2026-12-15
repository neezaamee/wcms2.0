<?php

namespace Tests\Feature;

use App\Models\Citizen;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CitizenRegistrationAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_register_page_renders_with_captcha_and_refresh_endpoint(): void
    {
        $response = $this->get(route('register'));

        $response->assertStatus(200);
        $response->assertSee('Create Citizen Account');
        $response->assertSee('Security Verification');
        $this->assertNotEmpty(session('register_captcha_answer'));

        $refresh = $this->getJson(route('register.captcha'));
        $refresh->assertStatus(200)->assertJsonStructure(['question']);
    }

    public function test_registration_rejects_wrong_captcha_and_invalid_inputs(): void
    {
        $initialUserCount = User::count();
        $this->get(route('register'));

        $response = $this->post(route('register'), [
            'name' => 'A',
            'father_name' => 'B',
            'gender' => 'invalid',
            'cnic' => '12345',
            'phone' => '0200-123',
            'email' => 'not-an-email',
            'password' => '12345',
            'password_confirmation' => '12345',
            'captcha' => '99999',
        ]);

        $response->assertSessionHasErrors([
            'name',
            'father_name',
            'gender',
            'cnic',
            'phone',
            'email',
            'password',
            'captcha',
            'terms',
        ]);
        $this->assertEquals($initialUserCount, User::count());
    }

    public function test_citizen_registration_normalizes_masked_inputs_sends_single_verification_email_and_blocks_unverified_access(): void
    {
        Notification::fake();

        $this->get(route('register'));
        $captchaAnswer = session('register_captcha_answer');

        $response = $this->post(route('register'), [
            'name' => 'muhammad ali',
            'father_name' => 'tariq mahmood',
            'gender' => 'male',
            'cnic' => '33100-1234567-1',
            'phone' => '0300-1234567',
            'email' => 'Ali.Citizen@Example.COM',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
            'captcha' => $captchaAnswer,
            'terms' => '1',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'ali.citizen@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('Muhammad Ali', $user->name);
        $this->assertEquals('3310012345671', $user->cnic);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue($user->hasRole('citizen'));

        $citizen = Citizen::where('user_id', $user->id)->first();
        $this->assertNotNull($citizen);
        $this->assertEquals('03001234567', $citizen->phone);
        $this->assertEquals('Tariq Mahmood', $citizen->father_name);

        // Exactly 1 verification email sent (no duplicate)
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);

        // Unverified user is blocked from accessing /dashboard and /profile
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->get(route('profile'))->assertRedirect(route('verification.notice'));

        // Verification notice page renders cleanly
        $this->actingAs($user)->get(route('verification.notice'))
            ->assertStatus(200)
            ->assertSee('Verify Your Email Address')
            ->assertSee('ali.citizen@example.com');

        // Verify email via signed link
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)->get($verificationUrl)->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        // Now verified user can access /dashboard
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertStatus(200);
    }
}
