<?php

namespace Tests\Feature\Auth;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Create Citizen Account');
        $response->assertSee('Security Verification');
    }

    public function test_new_users_can_register(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->get('/register');
        $captchaAnswer = session('register_captcha_answer');

        $response = $this->post('/register', [
            'name' => 'Test User',
            'father_name' => 'Father Name',
            'gender' => 'male',
            'cnic' => '33102-2155729-7',
            'phone' => '0302-2211000',
            'email' => 'test@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'captcha' => $captchaAnswer,
            'terms' => '1',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice'));
    }
}
