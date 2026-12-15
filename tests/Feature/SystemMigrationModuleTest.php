<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SystemMigrationModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_migrations_permissions_are_registered_and_assigned_only_to_super_admin(): void
    {
        $this->assertDatabaseHas('permissions', ['name' => 'migrations:view']);
        $this->assertDatabaseHas('permissions', ['name' => 'migrations:run']);
        $this->assertDatabaseHas('permissions', ['name' => 'migrations:cache-clear']);

        $superAdminRole = Role::findByName('super_admin');
        $adminRole = Role::findByName('admin');

        $this->assertTrue($superAdminRole->hasPermissionTo('migrations:view'));
        $this->assertTrue($superAdminRole->hasPermissionTo('migrations:run'));
        $this->assertTrue($superAdminRole->hasPermissionTo('migrations:cache-clear'));

        $this->assertFalse($adminRole->hasPermissionTo('migrations:view'));
        $this->assertFalse($adminRole->hasPermissionTo('migrations:run'));
    }

    public function test_super_admin_can_view_and_run_pending_migrations_and_clear_cache(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');

        // Simulate a pending migration by removing the latest migration entry from `migrations` table
        DB::table('migrations')->where('migration', '2026_12_09_182000_add_migrations_permissions')->delete();

        $indexResp = $this->actingAs($superAdmin)->get(route('system.migrations.index'));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('2026_12_09_182000_add_migrations_permissions');
        $indexResp->assertSee('Action Required');

        // Execute pending migration from UI
        $runResp = $this->actingAs($superAdmin)->post(route('system.migrations.run'));
        $runResp->assertRedirect(route('system.migrations.index'));
        $runResp->assertSessionHas('success');

        $this->assertDatabaseHas('migrations', ['migration' => '2026_12_09_182000_add_migrations_permissions']);
        $this->assertTrue(
            Activity::where('description', 'Executed Pending Database Migrations via UI')->exists()
        );

        // Clear caches from UI
        $cacheResp = $this->actingAs($superAdmin)->post(route('system.migrations.clear-cache'));
        $cacheResp->assertRedirect(route('system.migrations.index'));
        $cacheResp->assertSessionHas('success');
        $this->assertTrue(
            Activity::where('description', 'Cleared System Caches via UI')->exists()
        );
    }

    public function test_non_super_admin_is_blocked_even_with_permission_and_revoking_permission_blocks_run(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $admin->givePermissionTo(['migrations:view', 'migrations:run']);

        // Admin role must STILL be blocked (strictly Super Admin only)
        $this->actingAs($admin)->get(route('system.migrations.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('system.migrations.run'))->assertForbidden();

        // If migrations:run is revoked from super_admin role, running migrations is blocked
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');
        Role::findByName('super_admin')->revokePermissionTo('migrations:run');

        $this->actingAs($superAdmin)->post(route('system.migrations.run'))->assertForbidden();
    }

    public function test_fresh_deploy_bootstraps_permissions_cleanly_before_migration_has_run(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');

        // Simulate live server right after git pull before 2026_12_09_182000_add_migrations_permissions has run
        Permission::whereIn('name', ['migrations:view', 'migrations:run', 'migrations:cache-clear'])->delete();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->actingAs($superAdmin)
            ->get(route('system.migrations.index'))
            ->assertStatus(200)
            ->assertSee('Database Migrations');

        $this->assertDatabaseHas('permissions', ['name' => 'migrations:run']);
    }
}
