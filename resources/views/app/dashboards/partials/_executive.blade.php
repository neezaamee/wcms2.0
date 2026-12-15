<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $medicalToday ?? 0 }}"
            label="Medical Requests Today"
            icon="fas fa-file-medical"
            color="primary"
            trend="This Month: {{ number_format($medicalMonth ?? 0) }}"
            trendColor="primary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $challansToday ?? 0 }}"
            label="Traffic Challans Today"
            icon="fas fa-car-crash"
            color="warning"
            trend="Currently Bounded: {{ number_format($boundedTotal ?? 0) }}"
            trendColor="warning"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $warningsToday ?? 0 }}"
            label="Warnings Today"
            icon="fas fa-exclamation-triangle"
            color="danger"
            trend="This Month: {{ number_format($warningsMonth ?? 0) }}"
            trendColor="secondary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="PKR {{ number_format($revenueToday ?? 0) }}"
            label="1Bill Revenue Today"
            icon="fas fa-coins"
            color="success"
            trend="This Month: PKR {{ number_format($revenueMonth ?? 0) }}"
            trendColor="success"
        />
    </div>
</div>

<x-falcon.card title="Executive Oversight &amp; Reports" bodyClass="p-3">
    <p class="text-700 fs--1 mb-3">Access real-time analytics, operational summaries, and financial collection reports across units.</p>
    <div class="d-flex flex-wrap gap-2">
        @canany(['reports:view', 'reports:analytics'])
            <a href="{{ route('reports.analytics') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-chart-line me-1"></i> Analytics Overview
            </a>
        @endcanany
        @canany(['reports:finance', 'reports:view'])
            <a href="{{ route('reports.finance') }}" class="btn btn-falcon-default btn-sm">
                <i class="fas fa-coins me-1 text-success"></i> Revenue Reports
            </a>
        @endcanany
        @can('medical-requests:view')
            <a href="{{ route('medical-requests.index') }}" class="btn btn-falcon-default btn-sm">
                <i class="fas fa-file-medical me-1 text-primary"></i> Medical Requests
            </a>
        @endcan
    </div>
</x-falcon.card>
