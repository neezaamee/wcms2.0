@if(empty($dumpingPoint))
    <div class="alert alert-warning border-0 d-flex align-items-center mb-3">
        <i class="fas fa-exclamation-triangle fs-4 me-3"></i>
        <div class="fs--1">
            <strong>No Active Dumping Point Posting:</strong> Please contact the Administrator to link your staff posting to an active Dumping Point.
        </div>
    </div>
@endif

<div class="row g-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $totalBounded ?? 0 }}"
            label="Total Bounded (Current)"
            icon="fas fa-car"
            color="warning"
            trend="{{ $dumpingPoint?->name ?? 'Assigned Dumping Point' }}"
            trendColor="secondary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $paidBounded ?? 0 }}"
            label="Paid &amp; Ready to Release"
            icon="fas fa-check-circle"
            color="success"
            trend="1Bill verified for release"
            trendColor="success"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $unpaidBounded ?? 0 }}"
            label="Unpaid Pending"
            icon="fas fa-clock"
            color="danger"
            trend="Release locked until paid"
            trendColor="danger"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $releasedToday ?? 0 }}"
            label="Released Today"
            icon="fas fa-unlock-alt"
            color="info"
            trend="Handed over today"
            trendColor="info"
        />
    </div>

    <div class="col-lg-12">
        <x-falcon.card title="Bounded Vehicles at {{ $dumpingPoint?->name ?? 'Assigned Point' }}" bodyClass="p-0">
            <x-slot name="headerActions">
                <x-falcon.button href="{{ route('impound.check-status.form') }}" variant="falcon-default" size="sm" icon="fas fa-search">
                    Check PSID Status
                </x-falcon.button>
            </x-slot>

            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Vehicle Info</th>
                        <th>Violator</th>
                        <th>PSID</th>
                        <th>Amount</th>
                        <th class="text-center">Payment</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($boundedVehicles ?? [] as $challan)
                        <tr>
                            <td class="ps-3 align-middle">
                                <strong class="text-dark">{{ strtoupper($challan->vehicle_number) }}</strong><br>
                                <span class="text-500 fs--2">{{ ucfirst($challan->vehicle_type) }}</span>
                            </td>
                            <td class="align-middle">
                                <span class="fw-semi-bold text-800">{{ \Illuminate\Support\Str::title($challan->violator_name) }}</span><br>
                                <span class="text-500 font-monospace fs--2">{{ $challan->violator_cnic }}</span>
                            </td>
                            <td class="align-middle font-monospace fw-bold text-dark fs--2">{{ $challan->psid }}</td>
                            <td class="align-middle text-dark">Rs. {{ number_format((float) $challan->fine_amount) }}</td>
                            <td class="align-middle text-center">
                                @if($challan->isPaid())
                                    <x-falcon.badge variant="success"><span class="fas fa-check me-1"></span>Paid</x-falcon.badge>
                                @else
                                    <x-falcon.badge variant="secondary">Unpaid</x-falcon.badge>
                                @endif
                            </td>
                            <td class="align-middle text-end pe-3">
                                @if($challan->isPaid())
                                    <x-falcon.button href="{{ route('impound.release.form', $challan->id) }}" variant="primary" size="sm">
                                        Release
                                    </x-falcon.button>
                                @else
                                    <button class="btn btn-sm btn-secondary disabled" title="Payment Required" disabled>
                                        Release
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-500">
                                No bounded vehicles currently waiting at this dumping point.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-falcon.table>
        </x-falcon.card>
    </div>
</div>
