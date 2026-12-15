<div class="row g-3 mb-3">
    <div class="col-md-4">
        <x-falcon.statistic-card
            value="{{ $todayWarnings ?? 0 }}"
            label="Today's Warnings"
            icon="fas fa-exclamation-triangle"
            color="warning"
            trend="Road safety notices today"
            trendColor="warning"
        />
    </div>
    <div class="col-md-4">
        <x-falcon.statistic-card
            value="{{ $monthWarnings ?? 0 }}"
            label="Issued This Month"
            icon="fas fa-calendar-alt"
            color="primary"
            trend="{{ now()->format('F Y') }}"
            trendColor="primary"
        />
    </div>
    <div class="col-md-4">
        <x-falcon.statistic-card
            value="{{ $totalWarnings ?? 0 }}"
            label="Lifetime Warnings Issued"
            icon="fas fa-history"
            color="info"
            trend="Total recorded notices"
            trendColor="info"
        />
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12">
        <x-falcon.card title="Warning Enforcement Quick Actions" bodyClass="p-3" headerClass="bg-light">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="text-700 fs--1">Record warning notices with violation details and circle/sector tracking to promote road safety compliance.</span>
                <div class="d-flex flex-wrap gap-2">
                    <x-falcon.button href="{{ route('warnings.create') }}" variant="warning" size="sm" icon="fas fa-plus">
                        Issue Warning
                    </x-falcon.button>
                    <x-falcon.button href="{{ route('warnings.index') }}" variant="falcon-default" size="sm" icon="fas fa-list">
                        Warning History
                    </x-falcon.button>
                </div>
            </div>
        </x-falcon.card>
    </div>
</div>

<x-falcon.card title="Recent Warnings Issued by You" bodyClass="p-0">
    <x-falcon.table>
        <thead class="bg-200 text-900">
            <tr>
                <th class="ps-3">Date &amp; Time</th>
                <th>Violator Name</th>
                <th>CNIC</th>
                <th>Vehicle</th>
                <th>Violation Type</th>
                <th class="pe-3">Location</th>
            </tr>
        </thead>
        <tbody>
            @forelse($recentWarnings ?? [] as $warning)
                <tr>
                    <td class="ps-3 align-middle text-muted fs--2">{{ $warning->created_at?->format('d M Y, h:i A') }}</td>
                    <td class="align-middle fw-bold text-dark">{{ \Illuminate\Support\Str::title($warning->violator_name) }}</td>
                    <td class="align-middle font-monospace text-700 fs--1">{{ $warning->violator_cnic }}</td>
                    <td class="align-middle text-800">
                        <x-falcon.badge variant="secondary" class="me-1">{{ strtoupper($warning->vehicle_type) }}</x-falcon.badge>
                        <strong>{{ strtoupper($warning->vehicle_number) }}</strong>
                    </td>
                    <td class="align-middle text-danger fw-semi-bold">{{ $warning->violation_name }}</td>
                    <td class="align-middle pe-3 text-muted fs--1">{{ $warning->location ?? $warning->circle?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted fs--1">No warning notices recorded yet.</td>
                </tr>
            @endforelse
        </tbody>
    </x-falcon.table>
</x-falcon.card>
