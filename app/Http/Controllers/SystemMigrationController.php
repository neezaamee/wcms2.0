<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SystemMigrationController extends Controller
{
    private const PERMISSIONS = [
        'migrations:view',
        'migrations:run',
        'migrations:cache-clear',
    ];

    /**
     * Ensure migration permissions exist in DB even before the permission migration runs on a fresh deploy.
     */
    private function ensurePermissionsBootstrapped(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        if (Permission::where('name', 'migrations:view')->exists()) {
            return;
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $superAdminRole = Role::where('name', 'super_admin')->first();
        if ($superAdminRole) {
            $superAdminRole->givePermissionTo(self::PERMISSIONS);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Enforce BOTH Super Admin role AND explicit permission assignment.
     */
    private function authorizeSuperAdminPermission(string $permission): void
    {
        $user = Auth::user();
        if (! $user || ! $user->hasRole('super_admin')) {
            abort(403, 'Only Super Administrators can access System Migrations.');
        }

        $this->ensurePermissionsBootstrapped();

        if (! $user->hasPermissionTo($permission)) {
            abort(403, "Missing required permission: {$permission}");
        }
    }

    /**
     * Show pending & applied migrations and cache maintenance controls.
     */
    public function index()
    {
        $this->authorizeSuperAdminPermission('migrations:view');

        $files = collect(File::glob(database_path('migrations/*.php')))
            ->map(fn($path) => pathinfo($path, PATHINFO_FILENAME))
            ->sort()
            ->values();

        $ranMap = Schema::hasTable('migrations')
            ? DB::table('migrations')->pluck('batch', 'migration')->toArray()
            : [];

        $pendingMigrations = [];
        $appliedMigrations = [];

        foreach ($files as $migrationName) {
            if (array_key_exists($migrationName, $ranMap)) {
                $appliedMigrations[] = [
                    'name' => $migrationName,
                    'batch' => (int) $ranMap[$migrationName],
                ];
            } else {
                $pendingMigrations[] = $migrationName;
            }
        }

        // Sort applied migrations newest batch first, then name desc
        usort($appliedMigrations, function ($a, $b) {
            if ($a['batch'] === $b['batch']) {
                return strcmp($b['name'], $a['name']);
            }
            return $b['batch'] <=> $a['batch'];
        });

        $stats = [
            'total_files' => $files->count(),
            'applied_count' => count($appliedMigrations),
            'pending_count' => count($pendingMigrations),
            'latest_batch' => ! empty($ranMap) ? max($ranMap) : 0,
        ];

        return view('admin.migrations.index', compact(
            'pendingMigrations',
            'appliedMigrations',
            'stats'
        ));
    }

    /**
     * Execute pending database migrations (`php artisan migrate --force`).
     */
    public function run(Request $request)
    {
        $this->authorizeSuperAdminPermission('migrations:run');

        try {
            $exitCode = Artisan::call('migrate', ['--force' => true]);
            $output = trim(Artisan::output());

            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            activity()
                ->causedBy(Auth::user())
                ->withProperties([
                    'exit_code' => $exitCode,
                    'output' => $output,
                    'ip' => $request->ip(),
                ])
                ->log('Executed Pending Database Migrations via UI');

            if ($exitCode !== 0) {
                return redirect()
                    ->route('system.migrations.index')
                    ->with('error', 'Migration command returned non-zero exit code (' . $exitCode . ').')
                    ->with('artisan_output', $output);
            }

            return redirect()
                ->route('system.migrations.index')
                ->with('success', 'Pending database migrations executed successfully.')
                ->with('artisan_output', $output ?: 'Nothing to migrate.');
        } catch (\Throwable $e) {
            activity()
                ->causedBy(Auth::user())
                ->withProperties([
                    'error' => $e->getMessage(),
                    'ip' => $request->ip(),
                ])
                ->log('Database Migration via UI Failed');

            return redirect()
                ->route('system.migrations.index')
                ->with('error', 'Migration failed: ' . $e->getMessage());
        }
    }

    /**
     * Clear all Laravel & Spatie caches (`php artisan optimize:clear`).
     */
    public function clearCache(Request $request)
    {
        $this->authorizeSuperAdminPermission('migrations:cache-clear');

        try {
            $exitCode = Artisan::call('optimize:clear');
            $output = trim(Artisan::output());

            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            activity()
                ->causedBy(Auth::user())
                ->withProperties([
                    'exit_code' => $exitCode,
                    'output' => $output,
                    'ip' => $request->ip(),
                ])
                ->log('Cleared System Caches via UI');

            return redirect()
                ->route('system.migrations.index')
                ->with('success', 'All application, config, route, view, and permission caches cleared successfully.')
                ->with('artisan_output', $output);
        } catch (\Throwable $e) {
            return redirect()
                ->route('system.migrations.index')
                ->with('error', 'Failed to clear caches: ' . $e->getMessage());
        }
    }
}
