{{-- Row 1: Core Medical & Staff Metrics --}}
<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $totalCenters ?? 0 }}"
            label="Medical Centers"
            icon="fas fa-hospital"
            color="primary"
            trend="Citizens: {{ number_format($totalCitizens ?? 0) }}"
            trendColor="primary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $totalStaff ?? 0 }}"
            label="Total Staff"
            icon="fas fa-user-tie"
            color="info"
            trend="Posted: {{ $activePostings ?? 0 }} | Unlinked: {{ $unlinkedStaff ?? 0 }}"
            trendColor="info"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $requestsToday ?? 0 }}"
            label="Medical Requests Today"
            icon="fas fa-file-medical"
            color="warning"
            trend="All-Time: {{ number_format($totalRequests ?? 0) }}"
            trendColor="secondary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="PKR {{ number_format($todayCollection ?? 0) }}"
            label="Today's Collection"
            icon="fas fa-coins"
            color="success"
            trend="Paid Today: {{ $paidToday ?? 0 }}"
            trendColor="success"
        />
    </div>
</div>

{{-- Row 2: Traffic & Field Operations --}}
<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $totalDumpingPoints ?? 0 }}"
            label="Dumping Points"
            icon="fas fa-map-pin"
            color="primary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $boundedVehicles ?? 0 }}"
            label="Bounded Vehicles"
            icon="fas fa-car"
            color="danger"
            trend="Challans Today: {{ $challansToday ?? 0 }}"
            trendColor="warning"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $warningsToday ?? 0 }}"
            label="Warnings Today"
            icon="fas fa-exclamation-circle"
            color="warning"
            trend="This Month: {{ $warningsThisMonth ?? 0 }}"
            trendColor="info"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ number_format($totalCitizens ?? 0) }}"
            label="Registered Citizens"
            icon="fas fa-address-card"
            color="info"
        />
    </div>
</div>

{{-- Row 3: Center Queue & Quick Actions --}}
<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <x-falcon.card title="Medical Center Queue & Today's Activity" bodyClass="p-0">
            <x-slot name="headerActions">
                <a href="{{ route('medical-centers.index') }}" class="btn btn-link btn-sm px-0 fw-bold">
                    Manage Centers <span class="fas fa-chevron-right ms-1 fs--2"></span>
                </a>
            </x-slot>

            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Medical Center</th>
                        <th class="text-center">Requests Today</th>
                        <th class="text-center">Entertained Today</th>
                        <th class="text-end pe-3">Waiting Queue (Paid)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($centerReadiness ?? [] as $center)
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

    <div class="col-lg-4">
        <x-falcon.card title="Quick Actions" bodyClass="p-3" headerClass="bg-light">
            <div class="d-grid gap-2">
                <x-falcon.button href="{{ route('medical-centers.create') }}" variant="falcon-primary" class="text-start" icon="fas fa-plus">
                    Add Medical Center
                </x-falcon.button>
                <x-falcon.button href="{{ route('staff.create') }}" variant="falcon-info" class="text-start" icon="fas fa-user-plus">
                    Register New Staff
                </x-falcon.button>
                <x-falcon.button href="{{ route('staff-postings.index') }}" variant="falcon-success" class="text-start" icon="fas fa-exchange-alt">
                    Manage Staff Postings
                </x-falcon.button>
                <x-falcon.button href="{{ route('cities.index') }}" variant="falcon-warning" class="text-start" icon="fas fa-map-marker-alt">
                    Manage Regions
                </x-falcon.button>
            </div>
        </x-falcon.card>
    </div>
</div>

{{-- Row 4: Recent Activity Logs --}}
<div class="row">
    <div class="col-12">
        <x-falcon.card title="Recent Activity Logs" bodyClass="p-0">
            <x-slot name="headerActions">
                <a class="btn btn-link btn-sm px-0 fw-bold" href="{{ route('activity-logs.index') }}">
                    View All <span class="fas fa-chevron-right ms-1 fs--2"></span>
                </a>
            </x-slot>

            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Description</th>
                        <th>User</th>
                        <th class="text-end pe-3">Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentLogs ?? [] as $log)
                        @php /** @var \Spatie\Activitylog\Models\Activity $log */ @endphp
                        <tr>
                            <td class="ps-3 align-middle text-dark fw-semi-bold">{{ $log->description }}</td>
                            <td class="align-middle text-700">{{ $log->causer?->name ? \Illuminate\Support\Str::title($log->causer->name) : 'System' }}</td>
                            <td class="align-middle text-end pe-3 text-muted fs--2">{{ $log->created_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center py-4 text-muted">No recent logs found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-falcon.table>
        </x-falcon.card>
    </div>
</div>
