{{-- Row 1: Today's System-Wide Operations --}}
<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $medicalToday ?? 0 }}"
            label="Medical Requests Today"
            icon="fas fa-file-medical"
            color="primary"
            trend="Paid: {{ $medicalPaidToday ?? 0 }} | Entertained: {{ $medicalEntertainedToday ?? 0 }}"
            trendColor="primary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $challansToday ?? 0 }}"
            label="Traffic Challans Today"
            icon="fas fa-car-crash"
            color="warning"
            trend="Bounded: {{ $boundedTotal ?? 0 }} | Released Today: {{ $releasedToday ?? 0 }}"
            trendColor="warning"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $warningsToday ?? 0 }}"
            label="Warnings Issued Today"
            icon="fas fa-exclamation-triangle"
            color="danger"
            trend="All-Time: {{ number_format($warningsTotal ?? 0) }}"
            trendColor="secondary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="PKR {{ number_format($revenueToday ?? 0) }}"
            label="Revenue Today"
            icon="fas fa-coins"
            color="success"
            trend="This Month: PKR {{ number_format($revenueMonth ?? 0) }}"
            trendColor="success"
        />
    </div>
</div>

{{-- Row 2: System & Infrastructure --}}
<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $totalUsers ?? 0 }}"
            label="Total Users"
            icon="fas fa-users"
            color="primary"
            trend="System Roles: {{ $totalRoles ?? 0 }}"
            trendColor="info"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $totalCenters ?? 0 }}"
            label="Medical Centers"
            icon="fas fa-hospital"
            color="info"
            trend="Total Staff: {{ $totalStaff ?? 0 }}"
            trendColor="info"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ number_format($totalLogs ?? 0) }}"
            label="Audit Logs"
            icon="fas fa-history"
            color="warning"
            trend="Today: {{ $logsToday ?? 0 }}"
            trendColor="warning"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $totalBackups ?? 0 }}"
            label="Security Backups"
            icon="fas fa-shield-alt"
            color="success"
            trend="{{ ($lastBackupAt ?? null) ? 'Latest: ' . $lastBackupAt : 'No backups yet' }}"
            trendColor="{{ ($lastBackupAt ?? null) ? 'success' : 'secondary' }}"
        />
    </div>
</div>

{{-- Row 3: Center Activity Today + Recent Audit Logs & Quick Links --}}
<div class="row g-3">
    <div class="col-lg-6">
        <x-falcon.card title="Medical Centers Activity Today" bodyClass="p-0">
            <x-slot name="headerActions">
                <a href="{{ route('medical-requests.index') }}" class="btn btn-link btn-sm px-0 fw-bold">
                    View Requests <span class="fas fa-chevron-right ms-1 fs--2"></span>
                </a>
            </x-slot>

            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Medical Center</th>
                        <th class="text-center">Today</th>
                        <th class="text-center">Entertained</th>
                        <th class="text-end pe-3">Queue</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($centerSummaryToday ?? [] as $center)
                        <tr>
                            <td class="ps-3 align-middle fw-semi-bold text-dark">{{ $center->name }}</td>
                            <td class="align-middle text-center">
                                <span class="badge badge-soft-primary text-primary fs--2">{{ $center->requests_today_count }}</span>
                            </td>
                            <td class="align-middle text-center">
                                <span class="badge badge-soft-success text-success fs--2">{{ $center->entertained_today_count }}</span>
                            </td>
                            <td class="align-middle text-end pe-3">
                                <span class="badge badge-soft-info text-info fs--2">{{ $center->pending_paid_count }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted fs--1">No medical centers found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-falcon.table>
        </x-falcon.card>
    </div>

    <div class="col-lg-6">
        <x-falcon.card title="Recent System Audit Logs" bodyClass="p-0">
            <x-slot name="headerActions">
                <a href="{{ route('activity-logs.index') }}" class="btn btn-link btn-sm px-0 fw-bold">
                    View All <span class="fas fa-chevron-right ms-1 fs--2"></span>
                </a>
            </x-slot>

            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Activity</th>
                        <th>User</th>
                        <th class="text-end pe-3">When</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentLogs ?? [] as $log)
                        @php /** @var \Spatie\Activitylog\Models\Activity $log */ @endphp
                        <tr>
                            <td class="ps-3 align-middle text-dark fw-semi-bold fs--1">{{ $log->description }}</td>
                            <td class="align-middle text-700 fs--1">{{ $log->causer?->name ? \Illuminate\Support\Str::title($log->causer->name) : 'System' }}</td>
                            <td class="align-middle text-end pe-3 text-muted fs--2">{{ $log->created_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center py-4 text-muted fs--1">No recent audit logs.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-falcon.table>
        </x-falcon.card>
    </div>
</div>
