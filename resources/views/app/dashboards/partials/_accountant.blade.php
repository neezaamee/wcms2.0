{{-- Row 1: Primary Revenue & Receivables --}}
<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="PKR {{ number_format($todayRevenue ?? 0, 0) }}"
            label="Today's Collection"
            icon="fas fa-calendar-day"
            color="success"
            trend="Transactions: {{ $todayCount ?? 0 }}"
            trendColor="success"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="PKR {{ number_format($monthlyRevenue ?? 0, 0) }}"
            label="Monthly Revenue"
            icon="fas fa-money-bill-wave"
            color="primary"
            trend="All-Time: PKR {{ number_format($totalRevenue ?? 0, 0) }}"
            trendColor="primary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="PKR {{ number_format($unpaidReceivables ?? 0, 0) }}"
            label="Unpaid Receivables"
            icon="fas fa-hourglass-half"
            color="warning"
            trend="Med: {{ number_format($unpaidMedicalAmount ?? 0) }} | Challan: {{ number_format($unpaidChallanAmount ?? 0) }}"
            trendColor="warning"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $pendingRefunds ?? 0 }}"
            label="Pending Refunds"
            icon="fas fa-hand-holding-usd"
            color="danger"
            trend="Amount: PKR {{ number_format($pendingRefundAmount ?? 0, 0) }}"
            trendColor="danger"
        />
    </div>
</div>

{{-- Row 2: Revenue by Category & Failed Attempts --}}
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <x-falcon.statistic-card
            value="PKR {{ number_format($monthlyMedicalRevenue ?? 0, 0) }}"
            label="Medical Revenue (This Month)"
            icon="fas fa-file-medical"
            color="info"
            trend="Today: PKR {{ number_format($todayMedicalRevenue ?? 0, 0) }}"
            trendColor="info"
        />
    </div>
    <div class="col-md-4">
        <x-falcon.statistic-card
            value="PKR {{ number_format($monthlyChallanRevenue ?? 0, 0) }}"
            label="Challan Revenue (This Month)"
            icon="fas fa-car"
            color="primary"
            trend="Today: PKR {{ number_format($todayChallanRevenue ?? 0, 0) }}"
            trendColor="primary"
        />
    </div>
    <div class="col-md-4">
        <x-falcon.statistic-card
            value="{{ $failedTodayCount ?? 0 }}"
            label="Failed Payments Today"
            icon="fas fa-exclamation-triangle"
            color="danger"
            trend="All-Time Failed: {{ $failedTotalCount ?? 0 }}"
            trendColor="secondary"
        />
    </div>
</div>

{{-- Row 3: Recent Successful Payments & Right Sidebar --}}
<div class="row g-3">
    <div class="col-lg-8">
        <x-falcon.card title="Recent Successful Payments" bodyClass="p-0">
            <x-slot name="headerActions">
                <a href="{{ route('payments.index') }}" class="btn btn-link btn-sm px-0 fw-bold">
                    View All <span class="fas fa-chevron-right ms-1 fs--2"></span>
                </a>
            </x-slot>

            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Transaction / PSID</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Paid At</th>
                        <th class="text-end pe-3">Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentPayments ?? [] as $payment)
                        @php /** @var \App\Models\Payment $payment */ @endphp
                        <tr>
                            <td class="ps-3 align-middle">
                                <div class="fw-bold text-dark fs--1">{{ $payment->transaction_id }}</div>
                                <small class="text-500 font-monospace fs--2">{{ $payment->psid }}</small>
                            </td>
                            <td class="align-middle">
                                @if($payment->challan_id)
                                    <x-falcon.badge variant="warning">Challan</x-falcon.badge>
                                @else
                                    <x-falcon.badge variant="info">Medical</x-falcon.badge>
                                @endif
                            </td>
                            <td class="align-middle fw-semi-bold text-dark">PKR {{ number_format($payment->amount, 0) }}</td>
                            <td class="align-middle">
                                <x-falcon.badge variant="success">
                                    {{ ucwords(str_replace('_', ' ', $payment->payment_method)) }}
                                </x-falcon.badge>
                            </td>
                            <td class="align-middle text-muted fs--2">{{ $payment->paid_at ? $payment->paid_at->format('M d, h:i A') : 'N/A' }}</td>
                            <td class="align-middle text-end pe-3">
                                <a href="{{ route('payments.receipt.download', $payment->id) }}" class="btn btn-link p-0 text-primary" title="Download Receipt">
                                    <span class="fas fa-file-pdf"></span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No recent successful payments recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-falcon.table>
        </x-falcon.card>
    </div>

    <div class="col-lg-4">
        <x-falcon.card title="This Month by Method" bodyClass="p-0" class="mb-3">
            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Method</th>
                        <th class="text-center">Count</th>
                        <th class="text-end pe-3">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($methodBreakdown ?? [] as $row)
                        <tr>
                            <td class="ps-3 align-middle fw-semi-bold text-dark fs--1">
                                {{ ucwords(str_replace('_', ' ', $row['method'])) }}
                            </td>
                            <td class="align-middle text-center fs--1">{{ $row['count'] }}</td>
                            <td class="align-middle text-end pe-3 fw-bold text-success fs--1">
                                PKR {{ number_format($row['total'], 0) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center py-3 text-muted fs--1">No payments this month.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-falcon.table>
        </x-falcon.card>

        <x-falcon.card title="Financial Tools" bodyClass="p-3" headerClass="bg-light">
            <div class="d-grid gap-2">
                <x-falcon.button href="{{ route('reports.payments.daily') }}" variant="falcon-success" class="text-start" icon="fas fa-file-invoice-dollar">
                    Daily Revenue Report
                </x-falcon.button>
                <x-falcon.button href="{{ route('reports.payments.monthly') }}" variant="falcon-primary" class="text-start" icon="fas fa-calendar-alt">
                    Monthly Revenue Report
                </x-falcon.button>
                <x-falcon.button href="{{ route('reports.payments.by-center') }}" variant="falcon-info" class="text-start" icon="fas fa-hospital">
                    Revenue by Medical Center
                </x-falcon.button>
                <x-falcon.button href="{{ route('payments.reconciliation') }}" variant="falcon-warning" class="text-start" icon="fas fa-sync-alt">
                    1Link Reconciliation &amp; Audit
                </x-falcon.button>
                <x-falcon.button href="{{ route('refunds.index') }}" variant="falcon-danger" class="text-start" icon="fas fa-hand-holding-usd">
                    Manage Refunds
                </x-falcon.button>
            </div>
        </x-falcon.card>
    </div>
</div>
