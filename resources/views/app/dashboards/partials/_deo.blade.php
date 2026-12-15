<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $myMedicalToday ?? 0 }}"
            label="Medical Entries Today"
            icon="fas fa-file-medical"
            color="primary"
            trend="Lifetime Created: {{ number_format($myMedicalTotal ?? 0) }}"
            trendColor="primary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $myChallansToday ?? 0 }}"
            label="Challan Entries Today"
            icon="fas fa-file-invoice"
            color="warning"
            trend="Lifetime Created: {{ number_format($myChallansTotal ?? 0) }}"
            trendColor="warning"
        />
    </div>
    <div class="col-xxl-6">
        <x-falcon.card title="Data Entry Desk Actions" bodyClass="p-3">
            <div class="d-flex flex-wrap gap-2">
                @can('medical-requests:create')
                    <a href="{{ route('medical-requests.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus me-1"></i> New Medical Request
                    </a>
                @endcan
                @can('challans:create')
                    <a href="{{ route('challans.create') }}" class="btn btn-warning btn-sm">
                        <i class="fas fa-plus me-1"></i> New Traffic Challan
                    </a>
                @endcan
                @can('medical-requests:view')
                    <a href="{{ route('medical-requests.index') }}" class="btn btn-falcon-default btn-sm">
                        <i class="fas fa-list me-1"></i> Medical Requests List
                    </a>
                @endcan
            </div>
        </x-falcon.card>
    </div>
</div>

<x-falcon.card title="Recent Medical Requests Entered by You" bodyClass="p-0">
    <x-falcon.table>
        <thead class="bg-200 text-900">
            <tr>
                <th class="ps-3">Citizen</th>
                <th>1Bill PSID</th>
                <th>Medical Center</th>
                <th>Payment</th>
                <th class="text-end pe-3">Created</th>
            </tr>
        </thead>
        <tbody>
            @forelse($recentMedical ?? [] as $req)
                <tr>
                    <td class="ps-3 align-middle fw-bold text-dark">{{ \Illuminate\Support\Str::title($req->citizen->full_name ?? 'N/A') }}</td>
                    <td class="align-middle font-monospace fs--2">{{ $req->psid }}</td>
                    <td class="align-middle">{{ $req->medicalCenter?->name ?? 'N/A' }}</td>
                    <td class="align-middle">
                        <x-falcon.badge :variant="$req->payment_status === 'paid' ? 'success' : 'danger'">
                            {{ ucfirst($req->payment_status) }}
                        </x-falcon.badge>
                    </td>
                    <td class="align-middle text-end pe-3 text-muted fs--2">{{ $req->created_at?->format('d M Y, h:i A') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted fs--1">No entries created by your account yet.</td>
                </tr>
            @endforelse
        </tbody>
    </x-falcon.table>
</x-falcon.card>
