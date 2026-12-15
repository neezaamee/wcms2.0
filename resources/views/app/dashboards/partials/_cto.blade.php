@if(!($hasCityPosting ?? false))
    <div class="alert alert-warning border-0 d-flex align-items-center mb-3">
        <i class="fas fa-exclamation-triangle fs-4 me-3"></i>
        <div class="fs--1">
            <strong>No Active City Posting Assigned:</strong> Please contact the Administrator to assign an active city posting to your CTO staff profile so city-wide metrics can populate.
        </div>
    </div>
@endif

{{-- Row 1: City Command KPIs --}}
<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $medicalToday ?? 0 }}"
            label="Medical Requests Today ({{ $cityName ?? 'City' }})"
            icon="fas fa-file-medical"
            color="primary"
            trend="Ready for Doctor: {{ $pendingPaid ?? 0 }} | Unpaid: {{ $pendingUnpaid ?? 0 }}"
            trendColor="info"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $challansToday ?? 0 }}"
            label="Traffic Challans Today"
            icon="fas fa-car-crash"
            color="warning"
            trend="Bounded: {{ $boundedVehicles ?? 0 }} | Released Today: {{ $releasedToday ?? 0 }}"
            trendColor="warning"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $warningsToday ?? 0 }}"
            label="Warnings Issued Today"
            icon="fas fa-exclamation-triangle"
            color="danger"
            trend="This Month: {{ number_format($warningsMonth ?? 0) }}"
            trendColor="secondary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="PKR {{ number_format($revenueToday ?? 0) }}"
            label="City Collection Today"
            icon="fas fa-coins"
            color="success"
            trend="This Month: PKR {{ number_format($revenueMonth ?? 0) }}"
            trendColor="success"
        />
    </div>
</div>

{{-- Row 2: Monthly Medical Outcomes & Quick Reports --}}
<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $passedThisMonth ?? 0 }}"
            label="Medical Passed (This Month)"
            icon="fas fa-check-circle"
            color="success"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $failedThisMonth ?? 0 }}"
            label="Medical Failed (This Month)"
            icon="fas fa-times-circle"
            color="danger"
        />
    </div>
    <div class="col-xxl-6">
        <x-falcon.card title="CTO Command Reports &amp; Oversight" bodyClass="p-3">
            <div class="d-flex flex-wrap gap-2">
                @canany(['reports:view', 'reports:analytics'])
                    <a href="{{ route('reports.analytics') }}" class="btn btn-falcon-primary btn-sm">
                        <i class="fas fa-chart-pie me-1"></i> Analytics Dashboard
                    </a>
                @endcanany
                @can('reports:medical')
                    <a href="{{ route('reports.medical') }}" class="btn btn-falcon-default btn-sm">
                        <i class="fas fa-notes-medical me-1 text-primary"></i> Medical Report
                    </a>
                @endcan
                @canany(['reports:challans', 'reports:lifter-squad'])
                    <a href="{{ route('reports.challans') }}" class="btn btn-falcon-default btn-sm">
                        <i class="fas fa-car me-1 text-warning"></i> Challans Report
                    </a>
                @endcanany
                @can('reports:warnings')
                    <a href="{{ route('reports.warnings') }}" class="btn btn-falcon-default btn-sm">
                        <i class="fas fa-exclamation-circle me-1 text-danger"></i> Warnings Report
                    </a>
                @endcan
            </div>
        </x-falcon.card>
    </div>
</div>

@if(isset($centerSummary) && $centerSummary->isNotEmpty())
<div class="row g-3 mb-3">
    <div class="col-12">
        <x-falcon.card title="Medical Centers Activity Today ({{ $cityName ?? 'City' }})" bodyClass="p-0">
            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Medical Center</th>
                        <th class="text-center">Requests Today</th>
                        <th class="text-center">Waiting for Doctor</th>
                        <th class="text-end pe-3">Entertained Today</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($centerSummary as $center)
                        <tr>
                            <td class="ps-3 align-middle fw-semi-bold text-dark">{{ $center->name }}</td>
                            <td class="align-middle text-center">{{ $center->requests_today_count }}</td>
                            <td class="align-middle text-center">
                                <x-falcon.badge :variant="$center->pending_paid_count > 0 ? 'warning' : 'secondary'">
                                    {{ $center->pending_paid_count }}
                                </x-falcon.badge>
                            </td>
                            <td class="align-middle text-end pe-3 fw-bold text-success">{{ $center->entertained_today_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-falcon.table>
        </x-falcon.card>
    </div>
</div>
@endif

<div class="row">
    <div class="col-12">
        <x-falcon.card title="Recent Medical Requests ({{ $cityName ?? 'All' }})" bodyClass="p-0">
            <x-slot name="headerActions">
                <a href="{{ route('medical-requests.index') }}" class="btn btn-link btn-sm px-0 fw-bold">
                    View All <span class="fas fa-chevron-right ms-1 fs--2"></span>
                </a>
            </x-slot>

            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Citizen</th>
                        <th>PSID</th>
                        <th>Medical Center</th>
                        <th>Doctor</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th class="text-end pe-3">Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentRequests ?? [] as $request)
                        <tr>
                            <td class="ps-3 align-middle fw-bold text-dark">{{ \Illuminate\Support\Str::title($request->citizen->full_name ?? 'N/A') }}</td>
                            <td class="align-middle text-700 font-monospace fs--1">{{ $request->psid }}</td>
                            <td class="align-middle text-800">{{ $request->medicalCenter?->name ?? 'N/A' }}</td>
                            <td class="align-middle text-700 fs--1">
                                {{ $request->doctorActionBy ? \Illuminate\Support\Str::title($request->doctorActionBy->name) : '—' }}
                            </td>
                            <td class="align-middle">
                                <x-falcon.badge :variant="$request->payment_status === 'paid' ? 'success' : 'danger'">
                                    {{ ucfirst($request->payment_status) }}
                                </x-falcon.badge>
                            </td>
                            <td class="align-middle">
                                <x-falcon.badge :variant="$request->status === 'passed' ? 'success' : ($request->status === 'failed' ? 'danger' : 'warning')">
                                    {{ ucfirst($request->status) }}
                                </x-falcon.badge>
                            </td>
                            <td class="align-middle text-end pe-3 text-muted fs--2">{{ $request->created_at?->format('d M Y, h:i A') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted fs--1">No recent requests found in this city.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-falcon.table>
        </x-falcon.card>
    </div>
</div>
