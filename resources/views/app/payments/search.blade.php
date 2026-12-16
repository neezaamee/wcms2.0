@extends('layouts.app')
@section('page-title', 'Advanced Payment Search - ')

@section('cms-main-content')
    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0 text-900">Advanced Payment Search</h4>
            <x-falcon.button href="{{ route('payments.index') }}" variant="falcon-default" size="sm" icon="fas fa-arrow-left">
                Back to List
            </x-falcon.button>
        </div>

        <!-- Search Form -->
        <x-falcon.card title="Search Criteria" bodyClass="p-3" class="mb-3">
                <form action="{{ route('payments.search') }}" method="GET">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fs--1">Keyword (PSID / Txn ID)</label>
                            <input type="text" name="keyword" class="form-control form-control-sm" value="{{ request('keyword') }}"
                                placeholder="Enter PSID or Transaction ID">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fs--1">Citizen CNIC</label>
                            <input type="text" name="cnic" class="form-control form-control-sm" value="{{ request('cnic') }}"
                                placeholder="Enter CNIC">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fs--1">Medical Center</label>
                            <select name="medical_center_id" class="form-select form-select-sm">
                                <option value="">All Medical Centers</option>
                                @foreach ($medicalCenters as $center)
                                    <option value="{{ $center->id }}"
                                        {{ request('medical_center_id') == $center->id ? 'selected' : '' }}>
                                        {{ $center->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fs--1">Date From</label>
                            <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fs--1">Date To</label>
                            <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fs--1">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="">All Statuses</option>
                                <option value="success" {{ request('status') == 'success' ? 'selected' : '' }}>Success
                                </option>
                                <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed
                                </option>
                                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending
                                </option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fs--1">Payment Method</label>
                            <select name="payment_method" class="form-select form-select-sm">
                                <option value="">All Methods</option>
                                <option value="credit_card"
                                    {{ request('payment_method') == 'credit_card' ? 'selected' : '' }}>Credit Card</option>
                                <option value="debit_card"
                                    {{ request('payment_method') == 'debit_card' ? 'selected' : '' }}>Debit Card</option>
                                <option value="bank_transfer"
                                    {{ request('payment_method') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer
                                </option>
                                <option value="mobile_wallet"
                                    {{ request('payment_method') == 'mobile_wallet' ? 'selected' : '' }}>Mobile Wallet
                                </option>
                            </select>
                        </div>
                        <div class="col-12 text-end">
                            <a href="{{ route('payments.search') }}" class="btn btn-falcon-default btn-sm me-2">Reset</a>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <span class="fas fa-search me-1"></span> Search Payments
                            </button>
                        </div>
                    </div>
                </form>
        </x-falcon.card>

        <!-- Results Table -->
        @if (isset($payments) && $payments->count() > 0)
            <x-falcon.card title="Search Results ({{ $payments->total() }})" bodyClass="p-0">
                <x-falcon.table>
                    <thead class="bg-200 text-900">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Transaction ID</th>
                            <th>PSID</th>
                            <th>Citizen</th>
                            <th>Medical Center</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th class="text-end pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td class="ps-3 text-600 fs--2">{{ $payment->created_at->format('d-M-Y h:i A') }}</td>
                                <td><span class="font-monospace fs--2">{{ $payment->transaction_id }}</span></td>
                                <td><span class="font-monospace fs--2">{{ $payment->psid }}</span></td>
                                <td>
                                    <div class="fw-semi-bold text-900">{{ $payment->medicalRequest->citizen->full_name ?? 'N/A' }}</div>
                                    <small class="text-600 fs--2">{{ $payment->medicalRequest->citizen->cnic ?? '' }}</small>
                                </td>
                                <td>{{ $payment->medicalRequest->medicalCenter->name ?? 'N/A' }}</td>
                                <td class="fw-semi-bold">PKR {{ number_format($payment->amount) }}</td>
                                <td>
                                    <x-falcon.badge :variant="$payment->status === 'success' ? 'success' : ($payment->status === 'pending' ? 'warning' : 'danger')">
                                        {{ ucfirst($payment->status) }}
                                    </x-falcon.badge>
                                </td>
                                <td class="text-end pe-3">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('payments.show', $payment->id) }}" class="btn btn-falcon-default btn-sm"
                                            title="View Details" aria-label="View Details">
                                            <span class="fas fa-eye"></span>
                                        </a>
                                        @if ($payment->isSuccess())
                                            <button type="button"
                                                class="btn btn-falcon-default btn-sm dropdown-toggle dropdown-toggle-split"
                                                data-bs-toggle="dropdown" aria-label="Receipt options"></button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li><a class="dropdown-item"
                                                        href="{{ route('payments.receipt.download', $payment->id) }}">Download
                                                        PDF</a></li>
                                                <li><a class="dropdown-item"
                                                        href="{{ route('payments.receipt.thermal', $payment->id) }}">Thermal
                                                        Receipt</a></li>
                                            </ul>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-falcon.table>
                <x-slot name="footer">
                    <x-falcon.pagination>
                        {{ $payments->links() }}
                    </x-falcon.pagination>
                </x-slot>
            </x-falcon.card>
        @elseif(request()->has('keyword') || request()->has('status'))
            <div class="alert alert-soft-info text-center">
                <span class="fas fa-info-circle me-2"></span> No payments found matching your criteria.
            </div>
        @endif
    </div>
@endsection
