@extends('layouts.app')
@section('page-title', 'Payment Dashboard - ')

@section('cms-main-content')
    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Payment Dashboard</h4>
            <div>
                <span class="text-muted">Last updated: {{ now()->format('h:i A') }}</span>
            </div>
        </div>

        <!-- Key Metrics Cards -->
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <x-falcon.statistic-card
                    value="PKR {{ number_format($todayRevenue) }}"
                    label="Today's Revenue"
                    icon="fas fa-dollar-sign"
                    color="success"
                />
            </div>
            <div class="col-md-3">
                <x-falcon.statistic-card
                    value="PKR {{ number_format($monthlyRevenue) }}"
                    label="Monthly Revenue"
                    icon="fas fa-chart-line"
                    color="primary"
                />
            </div>
            <div class="col-md-3">
                <x-falcon.statistic-card
                    value="{{ number_format($todayTransactions) }}"
                    label="Today's Transactions"
                    icon="fas fa-receipt"
                    color="info"
                />
            </div>
            <div class="col-md-3">
                <x-falcon.statistic-card
                    value="{{ $successRate }}%"
                    label="Success Rate"
                    icon="fas fa-heartbeat"
                    color="{{ $successRate >= 80 ? 'success' : ($successRate >= 50 ? 'warning' : 'danger') }}"
                />
            </div>
        </div>

        <div class="row g-3">
            <!-- Recent Transactions -->
            <div class="col-md-8">
                <x-falcon.card title="Recent Transactions" bodyClass="p-0" class="h-100">
                    <x-slot name="headerActions">
                        <x-falcon.button href="{{ route('payments.index') }}" variant="falcon-default" size="sm">
                            View All
                        </x-falcon.button>
                    </x-slot>
                    <x-falcon.table>
                        <thead class="bg-200 text-900">
                            <tr>
                                <th class="ps-3">Time</th>
                                <th>Transaction ID</th>
                                <th>Citizen</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th class="text-end pe-3">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentPayments as $payment)
                                <tr>
                                    <td class="ps-3 text-600 fs--2">{{ $payment->created_at->format('h:i A') }}</td>
                                    <td>
                                        <span class="font-monospace fs--2">{{ $payment->transaction_id }}</span>
                                    </td>
                                    <td class="fw-semi-bold text-900">{{ $payment->medicalRequest->citizen->full_name ?? 'N/A' }}</td>
                                    <td>PKR {{ number_format($payment->amount) }}</td>
                                    <td>
                                        <x-falcon.badge :variant="$payment->status === 'success' ? 'success' : ($payment->status === 'pending' ? 'warning' : 'danger')">
                                            {{ ucfirst($payment->status) }}
                                        </x-falcon.badge>
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('payments.show', $payment->id) }}"
                                            class="btn btn-sm btn-falcon-default" aria-label="View payment">
                                            <span class="fas fa-eye"></span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-600">No transactions found today.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </x-falcon.table>
                </x-falcon.card>
            </div>

            <!-- Payment Methods Chart -->
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Payment Methods</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="paymentMethodsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const ctx = document.getElementById('paymentMethodsChart').getContext('2d');
                const data = @json($paymentMethods);

                const labels = Object.keys(data).map(key => key.replace('_', ' ').toUpperCase());
                const values = Object.values(data);

                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: values,
                            backgroundColor: [
                                '#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b'
                            ],
                            hoverOffset: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'bottom',
                            }
                        }
                    }
                });
            });
        </script>
    @endpush
@endsection
