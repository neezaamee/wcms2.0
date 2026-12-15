<?php

namespace Tests\Feature;

use App\Livewire\Users\UsersTable;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class SuperAdminUsersManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_super_admin_can_deactivate_and_reactivate_user_and_block_login(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');

        $targetUser = User::factory()->create([
            'email' => 'doctor.test@example.com',
            'password' => Hash::make('Password123'),
            'is_active' => true,
        ]);
        $targetUser->assignRole('doctor');

        $this->actingAs($superAdmin);

        Livewire::test(UsersTable::class)
            ->call('confirmToggleStatus', $targetUser->id)
            ->assertSet('confirmingStatusToggle', true)
            ->assertSet('statusToggleAction', 'deactivate')
            ->call('toggleUserStatus');

        $this->assertFalse($targetUser->fresh()->is_active);

        // Deactivated user cannot log in
        \Illuminate\Support\Facades\Auth::logout();
        $this->post(route('login'), [
            'login' => 'doctor.test@example.com',
            'password' => 'Password123',
        ])->assertSessionHasErrors('login');

        // Deactivated user with existing session is immediately logged out on next request
        $this->actingAs($targetUser->fresh())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        // Reactivate user
        $this->actingAs($superAdmin);
        Livewire::test(UsersTable::class)
            ->call('confirmToggleStatus', $targetUser->id)
            ->assertSet('statusToggleAction', 'activate')
            ->call('toggleUserStatus');

        $this->assertTrue($targetUser->fresh()->is_active);
    }

    public function test_super_admin_can_verify_email_and_reset_user_password(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');

        $user = User::factory()->unverified()->create([
            'password' => Hash::make('OldPass123'),
        ]);
        $user->assignRole('citizen');

        $this->actingAs($superAdmin);

        Livewire::test(UsersTable::class)
            ->call('verifyUserEmail', $user->id)
            ->call('openResetPassword', $user->id)
            ->set('newPassword', 'NewPass123!')
            ->set('newPasswordConfirmation', 'NewPass123!')
            ->call('resetUserPassword');

        $freshUser = $user->fresh();
        $this->assertTrue($freshUser->hasVerifiedEmail());
        $this->assertTrue(Hash::check('NewPass123!', $freshUser->password));
    }

    public function test_non_super_admin_cannot_perform_super_admin_user_actions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $target = User::factory()->create();
        $target->assignRole('citizen');

        $this->actingAs($admin);

        Livewire::test(UsersTable::class)
            ->call('confirmToggleStatus', $target->id)
            ->assertForbidden();

        Livewire::test(UsersTable::class)
            ->call('verifyUserEmail', $target->id)
            ->assertForbidden();
    }
}
