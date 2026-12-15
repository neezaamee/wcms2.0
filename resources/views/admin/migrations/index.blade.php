@extends('layouts.app')
@section('page-title', 'Database Migrations & Cache - ')

@section('cms-main-content')
{{-- Page Header Card --}}
<div class="card mb-3 shadow-sm border-0">
    <div class="card-body py-3 px-3 px-md-4">
        <div class="row align-items-center justify-content-between g-3">
            <div class="col-md-auto">
                <h5 class="mb-1 fw-bold text-dark d-flex align-items-center">
                    <span class="fas fa-server text-primary me-2"></span>Database Migrations &amp; System Cache
                    <span class="badge badge-soft-danger rounded-pill ms-2 fs--2">Super Admin Only</span>
                </h5>
                <p class="mb-0 fs--1 text-600">
                    Run pending database migrations and clear Laravel caches directly after deploying code updates.
                </p>
            </div>

            <div class="col-md-auto d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('backups.index') }}" class="btn btn-falcon-default btn-sm">
                    <span class="fas fa-database text-info me-1"></span>Database Backups
                </a>

                @if(auth()->user()->hasPermissionTo('migrations:cache-clear'))
                    <form action="{{ route('system.migrations.clear-cache') }}" method="POST" class="d-inline" id="clearCacheForm">
                        @csrf
                        <button type="submit" id="clearCacheBtn" class="btn btn-falcon-warning btn-sm">
                            <span class="fas fa-broom me-1"></span>Clear Caches (optimize:clear)
                        </button>
                    </form>
                @endif

                @if(($stats['pending_count'] ?? 0) > 0 && auth()->user()->hasPermissionTo('migrations:run'))
                    <button type="button" class="btn btn-primary btn-sm fw-semi-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#runMigrationsModal">
                        <span class="fas fa-play me-1"></span>Run {{ $stats['pending_count'] }} Pending {{ \Illuminate\Support\Str::plural('Migration', $stats['pending_count']) }}
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Row 1: KPI Cards --}}
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <x-falcon.statistic-card
            value="{{ $stats['total_files'] ?? 0 }}"
            label="Total Migration Files"
            icon="fas fa-file-code"
            color="primary"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-falcon.statistic-card
            value="{{ $stats['applied_count'] ?? 0 }}"
            label="Applied Migrations"
            icon="fas fa-check-circle"
            color="success"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-falcon.statistic-card
            value="{{ $stats['pending_count'] ?? 0 }}"
            label="Pending Migrations"
            icon="fas fa-hourglass-half"
            color="{{ ($stats['pending_count'] ?? 0) > 0 ? 'warning' : 'success' }}"
            trend="{{ ($stats['pending_count'] ?? 0) > 0 ? 'Action Required' : 'Database Up to Date' }}"
            trendColor="{{ ($stats['pending_count'] ?? 0) > 0 ? 'warning' : 'success' }}"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-falcon.statistic-card
            value="#{{ $stats['latest_batch'] ?? 0 }}"
            label="Latest Migration Batch"
            icon="fas fa-layer-group"
            color="info"
        />
    </div>
</div>

{{-- Artisan Output Console (when available) --}}
@if (session('artisan_output'))
    <div class="card mb-3 border-0 shadow-sm overflow-hidden">
        <div class="card-header bg-dark text-white py-2 px-3 d-flex justify-content-between align-items-center">
            <span class="fs--1 fw-semi-bold font-monospace">
                <span class="fas fa-terminal text-success me-2"></span>Artisan Command Output
            </span>
            <span class="badge bg-success fs--2">Completed</span>
        </div>
        <div class="card-body bg-900 p-3">
            <pre class="mb-0 text-200 font-monospace fs--2" style="white-space: pre-wrap;">{{ session('artisan_output') }}</pre>
        </div>
    </div>
@endif

{{-- Pending Migrations Section --}}
<div class="card mb-3 shadow-sm border-0">
    <div class="card-header bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-dark">
            <span class="fas fa-clock text-warning me-2"></span>Pending Migrations
            <span class="badge badge-soft-{{ count($pendingMigrations) > 0 ? 'warning' : 'success' }} rounded-pill ms-1 fs--2">
                {{ count($pendingMigrations) }}
            </span>
        </h6>
        @if(count($pendingMigrations) > 0 && auth()->user()->hasPermissionTo('migrations:run'))
            <button type="button" class="btn btn-primary btn-sm py-1 px-3 fs--2 fw-semi-bold" data-bs-toggle="modal" data-bs-target="#runMigrationsModal">
                <span class="fas fa-play me-1"></span>Run All Pending
            </button>
        @endif
    </div>
    <div class="card-body p-0">
        @if(count($pendingMigrations) > 0)
            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3" style="width: 60px;">#</th>
                        <th>Migration File</th>
                        <th class="text-end pe-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pendingMigrations as $idx => $migration)
                        <tr>
                            <td class="ps-3 text-muted fw-semi-bold">{{ $idx + 1 }}</td>
                            <td class="font-monospace fw-semi-bold text-dark fs--1">{{ $migration }}</td>
                            <td class="text-end pe-3">
                                <span class="badge badge-soft-warning text-warning fs--2">
                                    <i class="fas fa-hourglass-half me-1"></i>Pending
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-falcon.table>
        @else
            <div class="p-4 text-center text-muted fs--1">
                <span class="fas fa-check-circle text-success fa-2x mb-2 d-block"></span>
                <strong class="text-dark">All migrations are up to date!</strong>
                <div class="fs--2 text-500 mt-1">There are no pending database migrations to execute.</div>
            </div>
        @endif
    </div>
</div>

{{-- Applied Migrations History --}}
<div class="card mb-3 shadow-sm border-0">
    <div class="card-header bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-dark">
            <span class="fas fa-history text-success me-2"></span>Applied Migrations History
            <span class="badge badge-soft-success rounded-pill ms-1 fs--2">{{ count($appliedMigrations) }}</span>
        </h6>
    </div>
    <div class="card-body p-0">
        <x-falcon.table>
            <thead class="bg-200 text-900">
                <tr>
                    <th class="ps-3" style="width: 60px;">#</th>
                    <th>Migration File</th>
                    <th class="text-center" style="width: 110px;">Batch</th>
                    <th class="text-end pe-3" style="width: 120px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($appliedMigrations as $idx => $item)
                    <tr>
                        <td class="ps-3 text-muted">{{ $idx + 1 }}</td>
                        <td class="font-monospace text-800 fs--1">{{ $item['name'] }}</td>
                        <td class="text-center">
                            <span class="badge badge-soft-info text-info fs--2">Batch #{{ $item['batch'] }}</span>
                        </td>
                        <td class="text-end pe-3">
                            <span class="badge badge-soft-success text-success fs--2">
                                <i class="fas fa-check me-1"></i>Applied
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center py-4 text-muted fs--1">No applied migrations recorded.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-falcon.table>
    </div>
</div>

{{-- Run Pending Migrations Confirmation Modal --}}
@if(count($pendingMigrations) > 0 && auth()->user()->hasPermissionTo('migrations:run'))
<div class="modal fade" id="runMigrationsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('system.migrations.run') }}" method="POST" class="modal-content border-0 shadow-lg" id="runMigrationsForm">
            @csrf
            <div class="modal-header bg-primary py-3">
                <h5 class="modal-title text-white fw-bold">
                    <i class="fas fa-database me-2"></i>Confirm Database Migration
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-warning py-2 px-3 fs--1 mb-3">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    <strong>Tip:</strong> It is recommended to create a <a href="{{ route('backups.index') }}" class="fw-bold text-decoration-underline">Database Backup</a> before applying schema migrations on production.
                </div>

                <p class="fs--1 text-800 mb-2">
                    You are about to run <strong>{{ count($pendingMigrations) }}</strong> pending {{ \Illuminate\Support\Str::plural('migration', count($pendingMigrations)) }} (<code>php artisan migrate --force</code>):
                </p>

                <ul class="list-group list-group-flush border rounded mb-0 fs--2 font-monospace" style="max-height: 180px; overflow-y: auto;">
                    @foreach($pendingMigrations as $pending)
                        <li class="list-group-item py-1 px-2">{{ $pending }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="modal-footer bg-light py-2 justify-content-between">
                <button type="button" class="btn btn-falcon-default btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" id="confirmRunMigrationsBtn" class="btn btn-primary btn-sm px-4 fw-semi-bold">
                    <i class="fas fa-play me-1"></i>Execute Migrations Now
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const migForm = document.getElementById('runMigrationsForm');
    const migBtn = document.getElementById('confirmRunMigrationsBtn');
    if (migForm && migBtn) {
        migForm.addEventListener('submit', function () {
            migBtn.disabled = true;
            migBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Running Migrations...';
        });
    }

    const cacheForm = document.getElementById('clearCacheForm');
    const cacheBtn = document.getElementById('clearCacheBtn');
    if (cacheForm && cacheBtn) {
        cacheForm.addEventListener('submit', function () {
            cacheBtn.disabled = true;
            cacheBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Clearing Caches...';
        });
    }
});
</script>
@endsection
