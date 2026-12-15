<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $challansToday ?? 0 }}"
            label="Challans Today ({{ $scopeLabel ?? 'Circle' }})"
            icon="fas fa-file-invoice"
            color="primary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $boundedTotal ?? 0 }}"
            label="Bounded Vehicles"
            icon="fas fa-car"
            color="warning"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $medicalToday ?? 0 }}"
            label="Medical Requests Today"
            icon="fas fa-notes-medical"
            color="info"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $warningsToday ?? 0 }}"
            label="Warnings Today"
            icon="fas fa-exclamation-triangle"
            color="danger"
        />
    </div>
</div>

<x-falcon.card title="Recent Challans ({{ $scopeLabel ?? 'Jurisdiction' }})" bodyClass="p-0">
    <x-slot name="headerActions">
        @can('challans:view')
            <a href="{{ route('challans.index') }}" class="btn btn-link btn-sm px-0 fw-bold">View All</a>
        @endcan
    </x-slot>
    <x-falcon.table>
        <thead class="bg-200 text-900">
            <tr>
                <th class="ps-3">Date</th>
                <th>Vehicle</th>
                <th>Violator</th>
                <th>Fine</th>
                <th>Payment</th>
                <th class="text-end pe-3">Dumping Point</th>
            </tr>
        </thead>
        <tbody>
            @forelse($recentChallans ?? [] as $challan)
                <tr>
                    <td class="ps-3 align-middle text-muted fs--2">{{ $challan->created_at?->format('d M Y, h:i A') }}</td>
                    <td class="align-middle fw-bold text-dark">{{ strtoupper($challan->vehicle_number) }}</td>
                    <td class="align-middle">{{ \Illuminate\Support\Str::title($challan->violator_name) }}</td>
                    <td class="align-middle">Rs. {{ number_format((float) $challan->fine_amount) }}</td>
                    <td class="align-middle">
                        <x-falcon.badge :variant="$challan->payment_status === 'paid' ? 'success' : 'warning'">
                            {{ ucfirst($challan->payment_status) }}
                        </x-falcon.badge>
                    </td>
                    <td class="align-middle text-end pe-3 text-700 fs--1">{{ $challan->dumpingPoint?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted fs--1">No recent challans found in this jurisdiction.</td>
                </tr>
            @endforelse
        </tbody>
    </x-falcon.table>
</x-falcon.card>
