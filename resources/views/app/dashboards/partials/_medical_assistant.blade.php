@if ($medicalCenter ?? null)
    <div class="row mb-3">
        <div class="col-12">
            <div class="card border-0 shadow-sm bg-soft-primary overflow-hidden">
                <div class="card-body p-3">
                    <div class="row flex-between-center g-2">
                        <div class="col-md-8">
                            <h5 class="mb-2 text-primary fw-bold"><span class="fas fa-hospital me-2"></span>My Medical Center Information</h5>
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <p class="mb-0 fs--1 text-800"><strong>Name:</strong> {{ $medicalCenter->name }}</p>
                                </div>
                                <div class="col-sm-6">
                                    <p class="mb-0 fs--1 text-800"><strong>Location:</strong> {{ $medicalCenter->location ?? 'N/A' }}{{ ($cityName ?? null) ? ', ' . $cityName : '' }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end">
                            @can('medical-requests:create')
                                <a href="{{ route('medical-requests.create') }}" class="btn btn-primary btn-sm shadow-sm me-1">
                                    <span class="fas fa-plus me-1"></span> New Medical Request
                                </a>
                            @endcan
                            <a href="{{ route('medical-requests.index') }}" class="btn btn-falcon-default btn-sm">
                                <span class="fas fa-list me-1"></span> All Requests
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- Row 1: Today's Live Operations --}}
<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $todayTotal ?? 0 }}"
            label="Requests Today"
            icon="fas fa-calendar-day"
            color="primary"
            trend="Paid: {{ $todayPaid ?? 0 }} | Unpaid: {{ $todayUnpaid ?? 0 }}"
            trendColor="primary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $todayEntertained ?? 0 }}"
            label="Entertained Today"
            icon="fas fa-user-md"
            color="success"
            trend="Passed: {{ $todayPassed ?? 0 }} | Failed: {{ $todayFailed ?? 0 }}"
            trendColor="success"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $pendingPaid ?? 0 }}"
            label="Ready for Doctor"
            icon="fas fa-stethoscope"
            color="info"
            trend="Paid & awaiting exam"
            trendColor="info"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="PKR {{ number_format($todayCollection ?? 0) }}"
            label="Today's Collection"
            icon="fas fa-coins"
            color="warning"
            trend="Pending Unpaid: {{ $pendingUnpaid ?? 0 }}"
            trendColor="warning"
        />
    </div>
</div>

{{-- Row 2: Monthly Performance Summary --}}
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <x-falcon.statistic-card
            value="{{ $passedThisMonth ?? 0 }}"
            label="Passed (This Month)"
            icon="fas fa-check-circle"
            color="success"
        />
    </div>
    <div class="col-md-4">
        <x-falcon.statistic-card
            value="{{ $failedThisMonth ?? 0 }}"
            label="Failed (This Month)"
            icon="fas fa-times-circle"
            color="danger"
        />
    </div>
    <div class="col-md-4">
        <x-falcon.statistic-card
            value="{{ $passRateThisMonth ?? 0 }}%"
            label="Pass Rate (This Month)"
            icon="fas fa-chart-line"
            color="primary"
        />
    </div>
</div>

{{-- Row 3: Doctor Activity Today (Same Center) --}}
<div class="row g-3 mb-3">
    <div class="col-12">
        <x-falcon.card title="Doctor Activity Today (Same Center)" bodyClass="p-0">
            <x-slot name="headerActions">
                <span class="badge badge-soft-primary fs--2">
                    <i class="fas fa-calendar-check me-1"></i>{{ now()->format('d M, Y') }}
                </span>
            </x-slot>

            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Doctor</th>
                        <th class="text-center">Passed Today</th>
                        <th class="text-center">Failed Today</th>
                        <th class="text-center">Total Entertained</th>
                        <th class="text-end pe-3">Last Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($doctorStatsToday ?? [] as $docStat)
                        <tr>
                            <td class="ps-3 align-middle fw-bold text-dark">
                                <span class="fas fa-user-md text-primary me-2"></span>{{ \Illuminate\Support\Str::title($docStat['doctor_name']) }}
                            </td>
                            <td class="align-middle text-center">
                                <span class="badge badge-soft-success text-success fs--2">{{ $docStat['passed'] }}</span>
                            </td>
                            <td class="align-middle text-center">
                                <span class="badge badge-soft-danger text-danger fs--2">{{ $docStat['failed'] }}</span>
                            </td>
                            <td class="align-middle text-center fw-bold text-dark">
                                {{ $docStat['total'] }}
                            </td>
                            <td class="align-middle text-end pe-3 text-muted fs--2">
                                {{ $docStat['last_action_at'] ? \Carbon\Carbon::parse($docStat['last_action_at'])->format('h:i A') : 'No activity yet' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted fs--1">
                                No doctors posted or no requests entertained today at this center.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if(($doctorStatsToday ?? collect())->isNotEmpty())
                    <tfoot class="bg-100 fw-bold fs--1">
                        <tr>
                            <td class="ps-3">Total (Today)</td>
                            <td class="text-center text-success">{{ $todayPassed ?? 0 }}</td>
                            <td class="text-center text-danger">{{ $todayFailed ?? 0 }}</td>
                            <td class="text-center text-dark">{{ $todayEntertained ?? 0 }}</td>
                            <td class="pe-3"></td>
                        </tr>
                    </tfoot>
                @endif
            </x-falcon.table>
        </x-falcon.card>
    </div>
</div>

{{-- Row 4: Recent Medical Requests --}}
<div class="row">
    <div class="col-12">
        <x-falcon.card title="Recent Medical Requests" bodyClass="p-0">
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
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Doctor</th>
                        <th class="text-end pe-3">Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentRequests ?? [] as $request)
                        @php /** @var \App\Models\MedicalRequest $request */ @endphp
                        <tr>
                            <td class="ps-3 align-middle">
                                <a href="{{ route('medical-requests.show', $request->id) }}" class="fw-bold text-dark text-decoration-none">
                                    {{ $request->citizen?->full_name ? \Illuminate\Support\Str::title($request->citizen->full_name) : 'N/A' }}
                                </a>
                            </td>
                            <td class="align-middle text-700 fs--1 font-monospace">{{ $request->psid }}</td>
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
                            <td class="align-middle text-700 fs--1">
                                {{ $request->doctorActionBy ? \Illuminate\Support\Str::title($request->doctorActionBy->name) : '—' }}
                            </td>
                            <td class="align-middle text-end pe-3 text-muted fs--2">{{ $request->created_at->format('M d, Y h:i A') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted fs--1">No recent requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-falcon.table>
        </x-falcon.card>
    </div>
</div>
