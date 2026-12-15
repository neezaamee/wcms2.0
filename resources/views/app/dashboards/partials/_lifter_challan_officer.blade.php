<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $todayChallans ?? 0 }}"
            label="Today's Challans"
            icon="fas fa-file-invoice"
            color="primary"
            trend="Today's Fine Value: PKR {{ number_format($todayFineValue ?? 0) }}"
            trendColor="primary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $totalChallans ?? 0 }}"
            label="Lifetime Challans Issued"
            icon="fas fa-history"
            color="info"
            trend="Paid: {{ $paidChallans ?? 0 }} | Unpaid: {{ $unpaidChallans ?? 0 }}"
            trendColor="info"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $unpaidChallans ?? 0 }}"
            label="Unpaid Challans"
            icon="fas fa-clock"
            color="warning"
            trend="Awaiting 1Bill Payment"
            trendColor="warning"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $boundedByMe ?? 0 }}"
            label="Currently Bounded"
            icon="fas fa-car-side"
            color="danger"
            trend="Impounded &amp; awaiting release"
            trendColor="secondary"
        />
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12">
        <x-falcon.card title="Lifter &amp; Enforcement Quick Actions" bodyClass="p-3" headerClass="bg-light">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="text-700 fs--1">Issue new lifter e-challans with automatic 24-digit 1Bill PSID generation or review your enforcement log.</span>
                <div class="d-flex flex-wrap gap-2">
                    <x-falcon.button href="{{ route('challans.create') }}" variant="primary" size="sm" icon="fas fa-plus">
                        Issue New Challan
                    </x-falcon.button>
                    <x-falcon.button href="{{ route('challans.index') }}" variant="falcon-default" size="sm" icon="fas fa-list">
                        View All Challans
                    </x-falcon.button>
                </div>
            </div>
        </x-falcon.card>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <x-falcon.card title="Recent Challans Issued by You" bodyClass="p-0">
            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Date &amp; Time</th>
                        <th>Vehicle</th>
                        <th>Violator</th>
                        <th>1Bill PSID</th>
                        <th>Fine</th>
                        <th>Payment</th>
                        <th class="text-end pe-3">Dumping Point</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentChallans ?? [] as $challan)
                        <tr>
                            <td class="ps-3 align-middle text-muted fs--2">{{ $challan->created_at?->format('d M Y, h:i A') }}</td>
                            <td class="align-middle">
                                <x-falcon.badge variant="secondary" class="me-1">{{ strtoupper($challan->vehicle_type) }}</x-falcon.badge>
                                <strong class="text-dark">{{ strtoupper($challan->vehicle_number) }}</strong>
                            </td>
                            <td class="align-middle fw-semi-bold text-800">{{ \Illuminate\Support\Str::title($challan->violator_name) }}</td>
                            <td class="align-middle font-monospace fs--2">{{ $challan->psid }}</td>
                            <td class="align-middle fw-bold text-dark">Rs. {{ number_format((float) $challan->fine_amount) }}</td>
                            <td class="align-middle">
                                <x-falcon.badge :variant="$challan->payment_status === 'paid' ? 'success' : 'warning'">
                                    {{ ucfirst($challan->payment_status) }}
                                </x-falcon.badge>
                            </td>
                            <td class="align-middle text-end pe-3 text-700 fs--1">{{ $challan->dumpingPoint?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted fs--1">No challans issued yet. Click <strong>Issue New Challan</strong> above to begin.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-falcon.table>
        </x-falcon.card>
    </div>
</div>
