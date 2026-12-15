@extends('layouts.app')
@section('page-title', '1Link Reconciliation & Audit - ')

@section('cms-main-content')
<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $inquiriesToday ?? 0 }}"
            label="1Link Inquiries Today"
            icon="fas fa-exchange-alt"
            color="primary"
            trend="All-Time: {{ number_format($inquiriesTotal ?? 0) }}"
            trendColor="primary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $callbacksToday ?? 0 }}"
            label="1Link Callbacks Today"
            icon="fas fa-check-double"
            color="success"
            trend="All-Time: {{ number_format($callbacksTotal ?? 0) }}"
            trendColor="success"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $reconciledTotal ?? 0 }}"
            label="CSV Reconciled Bills"
            icon="fas fa-file-csv"
            color="info"
            trend="Synced from settlement files"
            trendColor="info"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $discrepancyCount ?? 0 }}"
            label="State Discrepancies"
            icon="fas fa-exclamation-triangle"
            color="{{ ($discrepancyCount ?? 0) > 0 ? 'danger' : 'success' }}"
            trend="{{ ($discrepancyCount ?? 0) > 0 ? 'Requires audit review' : 'Ledger 100% consistent' }}"
            trendColor="{{ ($discrepancyCount ?? 0) > 0 ? 'danger' : 'success' }}"
        />
    </div>
</div>

{{-- 1Link Bank Settlement CSV Batch Checker --}}
<x-falcon.card title="1Link Bank Settlement CSV Reconciliation" bodyClass="p-3" class="mb-3">
    <x-slot name="headerActions">
        <x-falcon.button href="{{ route('payments.index') }}" variant="falcon-default" size="sm" icon="fas fa-arrow-left">
            All Payments
        </x-falcon.button>
    </x-slot>

    <form action="{{ route('payments.reconciliation.csv') }}" method="POST" enctype="multipart/form-data" class="row g-3 align-items-end">
        @csrf
        <div class="col-md-6">
            <label for="settlementFile" class="form-label fs--1 fw-semi-bold mb-1">
                Settlement CSV File <span class="text-500 fw-normal">(Columns: <code>consumer_number, transaction_id, amount_paid</code>)</span>
            </label>
            <input type="file" name="settlement_file" id="settlementFile" accept=".csv,.txt" class="form-control form-control-sm" required>
        </div>
        @hasanyrole('super_admin|accountant')
            <div class="col-md-3">
                <div class="form-check mb-1">
                    <input class="form-check-input" type="checkbox" name="auto_sync" id="autoSyncCheck" value="1">
                    <label class="form-check-label fs--1 fw-semi-bold text-800" for="autoSyncCheck">
                        Auto-mark missing bills as Paid
                    </label>
                </div>
            </div>
        @endhasanyrole
        <div class="col-md-3 text-md-end">
            <button type="submit" class="btn btn-primary btn-sm px-3">
                <i class="fas fa-sync-alt me-1"></i> Analyze / Reconcile CSV
            </button>
        </div>
    </form>

    @if(!empty($csvReport))
        <hr class="my-3">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge badge-soft-primary fs--1">Total Rows: {{ $csvReport['summary']['total_rows'] }}</span>
            <span class="badge badge-soft-success fs--1">Already Matched: {{ $csvReport['summary']['matched'] }}</span>
            @if($csvReport['summary']['reconciled_now'] > 0)
                <span class="badge bg-success text-white fs--1">Reconciled Now: {{ $csvReport['summary']['reconciled_now'] }}</span>
            @endif
            @if($csvReport['summary']['missing_locally'] > 0)
                <span class="badge badge-soft-warning fs--1">Unpaid Locally: {{ $csvReport['summary']['missing_locally'] }}</span>
            @endif
            @if($csvReport['summary']['amount_mismatch'] > 0)
                <span class="badge badge-soft-danger fs--1">Amount Mismatch: {{ $csvReport['summary']['amount_mismatch'] }}</span>
            @endif
            @if($csvReport['summary']['not_found'] > 0)
                <span class="badge badge-soft-secondary fs--1">Not Found: {{ $csvReport['summary']['not_found'] }}</span>
            @endif
        </div>

        <x-falcon.table>
            <thead class="bg-200 text-900">
                <tr>
                    <th class="ps-3">PSID</th>
                    <th>Transaction ID</th>
                    <th>Target Record</th>
                    <th>Bank Amount</th>
                    <th>WCMS Amount</th>
                    <th class="text-end pe-3">Reconciliation Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($csvReport['items'] as $item)
                    <tr>
                        <td class="ps-3 align-middle font-monospace fs--2">{{ $item['psid'] }}</td>
                        <td class="align-middle font-monospace fs--2">{{ $item['transaction_id'] }}</td>
                        <td class="align-middle fw-semi-bold">{{ $item['entity'] }}</td>
                        <td class="align-middle">PKR {{ number_format($item['bank_amount'], 2) }}</td>
                        <td class="align-middle">{{ $item['local_amount'] !== null ? 'PKR ' . number_format($item['local_amount'], 2) : '—' }}</td>
                        <td class="align-middle text-end pe-3">
                            @if($item['outcome'] === 'matched')
                                <x-falcon.badge variant="success">Matched</x-falcon.badge>
                            @elseif($item['outcome'] === 'reconciled_now')
                                <x-falcon.badge variant="info">Reconciled &amp; Marked Paid</x-falcon.badge>
                            @elseif($item['outcome'] === 'missing_locally')
                                <x-falcon.badge variant="warning">Missing Locally (Unpaid)</x-falcon.badge>
                            @elseif($item['outcome'] === 'amount_mismatch')
                                <x-falcon.badge variant="danger">Amount Mismatch</x-falcon.badge>
                            @else
                                <x-falcon.badge variant="secondary">PSID Not Found</x-falcon.badge>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-falcon.table>
    @endif
</x-falcon.card>

{{-- 1Link Audit Trail Table --}}
<x-falcon.card title="1Link &amp; Payment Gateway Audit Stream" bodyClass="p-0">
    <x-falcon.filter-panel>
        <form action="{{ route('payments.reconciliation') }}" method="GET" class="row g-2 align-items-center w-100 m-0 p-0">
            <div class="col-sm-auto">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search PSID or IP...">
            </div>
            <div class="col-sm-auto">
                <select name="action" class="form-select form-select-sm">
                    <option value="">All Actions</option>
                    @foreach(['inquiry' => 'Bank Inquiry', 'payment' => 'Bank Callback Payment', 'reconcile' => 'CSV Reconciled', 'viewed' => 'Admin Viewed'] as $actKey => $actLabel)
                        <option value="{{ $actKey }}" {{ request('action') === $actKey ? 'selected' : '' }}>{{ $actLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-auto">
                <button type="submit" class="btn btn-falcon-primary btn-sm">Filter</button>
                @if(request()->anyFilled(['search', 'action']))
                    <a href="{{ route('payments.reconciliation') }}" class="btn btn-falcon-default btn-sm ms-1">Clear</a>
                @endif
            </div>
        </form>
    </x-falcon.filter-panel>

    <x-falcon.table>
        <thead class="bg-200 text-900">
            <tr>
                <th class="ps-3">Timestamp</th>
                <th>Action</th>
                <th>State</th>
                <th>Details / PSID</th>
                <th>Actor / Source IP</th>
            </tr>
        </thead>
        <tbody>
            @forelse($auditLogs as $log)
                <tr>
                    <td class="ps-3 align-middle text-muted fs--2">{{ $log->created_at?->format('d M Y, h:i:s A') }}</td>
                    <td class="align-middle">
                        <x-falcon.badge :variant="in_array($log->action, ['payment', 'payment_1link', 'reconcile']) ? 'success' : 'primary'">
                            {{ strtoupper($log->action) }}
                        </x-falcon.badge>
                    </td>
                    <td class="align-middle fs--2 font-monospace">
                        {{ $log->old_status ?? '—' }} &rarr; {{ $log->new_status ?? '—' }}
                    </td>
                    <td class="align-middle fs--1 text-800">{{ $log->reason ?? '—' }}</td>
                    <td class="align-middle fs--2 text-600">
                        {{ $log->user?->name ?? '1Link Gateway' }}
                        @if($log->ip_address)
                            <span class="font-monospace text-500">({{ $log->ip_address }})</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted fs--1">No 1Link audit logs recorded yet.</td>
                </tr>
            @endforelse
        </tbody>
    </x-falcon.table>

    @if($auditLogs->hasPages())
        <div class="card-footer bg-light py-2">
            {{ $auditLogs->links() }}
        </div>
    @endif
</x-falcon.card>
@endsection
