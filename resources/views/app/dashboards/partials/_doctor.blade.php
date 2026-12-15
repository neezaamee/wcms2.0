@if ($medicalCenter ?? null)
    <div class="row mb-3">
        <div class="col-12">
            <div class="card border-0 shadow-sm bg-soft-primary overflow-hidden">
                <div class="card-body p-3">
                    <div class="row flex-between-center g-2">
                        <div class="col-md-8">
                            <h5 class="mb-2 text-primary fw-bold"><span class="fas fa-hospital me-2"></span>My Medical Center Information</h5>
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <p class="mb-0 fs--1 text-800"><strong>Name:</strong> {{ $medicalCenter->name }}</p>
                                </div>
                                <div class="col-sm-6">
                                    <p class="mb-0 fs--1 text-800"><strong>Location:</strong> {{ $medicalCenter->location ?? 'N/A' }}{{ ($cityName ?? null) ? ', ' . $cityName : '' }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <a href="{{ route('medical-requests.index') }}" class="btn btn-falcon-primary btn-sm">
                                <span class="fas fa-list me-1"></span> All Medical Requests
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- Row 1: Doctor Queue & Personal Productivity --}}
<div class="row g-3 mb-3">
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $pendingPaid ?? 0 }}"
            label="Waiting in Queue"
            icon="fas fa-stethoscope"
            color="info"
            trend="Unpaid Pending: {{ $pendingUnpaid ?? 0 }}"
            trendColor="warning"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $myTodayTotal ?? 0 }}"
            label="Examined by Me Today"
            icon="fas fa-user-md"
            color="primary"
            trend="Passed: {{ $myTodayPassed ?? 0 }} | Failed: {{ $myTodayFailed ?? 0 }}"
            trendColor="success"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ $myMonthTotal ?? 0 }}"
            label="My Exams (This Month)"
            icon="fas fa-chart-line"
            color="success"
            trend="Pass Rate: {{ $myMonthPassRate ?? 0 }}%"
            trendColor="primary"
        />
    </div>
    <div class="col-md-6 col-xxl-3">
        <x-falcon.statistic-card
            value="{{ ($passedThisMonth ?? 0) + ($failedThisMonth ?? 0) }}"
            label="Center Total (This Month)"
            icon="fas fa-hospital-user"
            color="warning"
            trend="Passed: {{ $passedThisMonth ?? 0 }} | Failed: {{ $failedThisMonth ?? 0 }}"
            trendColor="info"
        />
    </div>
</div>

{{-- Row 2: Ready for Examination (Paid & Pending Queue) --}}
<div class="row g-3 mb-3">
    <div class="col-12">
        <x-falcon.card title="Ready for Examination (Paid Queue)" bodyClass="p-0">
            <x-slot name="headerActions">
                <span class="badge badge-soft-info fs--2">{{ ($actionableQueue ?? collect())->count() }} Shown</span>
            </x-slot>

            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Citizen</th>
                        <th>CNIC</th>
                        <th>PSID</th>
                        <th>Waiting Since</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($actionableQueue ?? [] as $request)
                        @php /** @var \App\Models\MedicalRequest $request */ @endphp
                        <tr>
                            <td class="ps-3 align-middle fw-bold">
                                <a href="{{ route('medical-requests.show', $request->id) }}" class="text-dark text-decoration-none">
                                    {{ $request->citizen?->full_name ? \Illuminate\Support\Str::title($request->citizen->full_name) : 'N/A' }}
                                </a>
                            </td>
                            <td class="align-middle font-monospace fs--2 text-muted">{{ $request->citizen->cnic ?? 'N/A' }}</td>
                            <td class="align-middle font-monospace fs--2 text-700">{{ $request->psid }}</td>
                            <td class="align-middle text-muted fs--2">{{ $request->created_at->diffForHumans() }}</td>
                            <td class="align-middle text-end pe-3 white-space-nowrap">
                                <div class="d-inline-flex align-items-center gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-success btn-sm px-2 py-1 fs--2 fw-semi-bold"
                                        data-bs-toggle="modal"
                                        data-bs-target="#doctorDashDecisionModal"
                                        data-url="{{ route('medical-requests.update', $request->id) }}"
                                        data-action="passed"
                                        data-citizen="{{ $request->citizen?->full_name ? \Illuminate\Support\Str::title($request->citizen->full_name) : 'N/A' }}"
                                        data-cnic="{{ $request->citizen->cnic ?? 'N/A' }}"
                                        data-psid="{{ $request->psid }}"
                                        title="Pass Exam"
                                    >
                                        <span class="fas fa-check me-1"></span>Pass
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger btn-sm px-2 py-1 fs--2 fw-semi-bold"
                                        data-bs-toggle="modal"
                                        data-bs-target="#doctorDashDecisionModal"
                                        data-url="{{ route('medical-requests.update', $request->id) }}"
                                        data-action="failed"
                                        data-citizen="{{ $request->citizen?->full_name ? \Illuminate\Support\Str::title($request->citizen->full_name) : 'N/A' }}"
                                        data-cnic="{{ $request->citizen->cnic ?? 'N/A' }}"
                                        data-psid="{{ $request->psid }}"
                                        title="Fail Exam"
                                    >
                                        <span class="fas fa-times me-1"></span>Fail
                                    </button>
                                    <a href="{{ route('medical-requests.show', $request->id) }}" class="btn btn-falcon-default btn-sm px-2 py-1 ms-1" title="View Details">
                                        <span class="fas fa-eye text-info"></span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted fs--1">No paid requests waiting for examination.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-falcon.table>
        </x-falcon.card>
    </div>
</div>

{{-- Row 3: My Recent Decisions --}}
<div class="row">
    <div class="col-12">
        <x-falcon.card title="My Recent Examination Decisions" bodyClass="p-0">
            <x-slot name="headerActions">
                <a href="{{ route('medical-requests.index') }}" class="btn btn-link btn-sm px-0 fw-bold">
                    View All <span class="fas fa-chevron-right ms-1 fs--2"></span>
                </a>
            </x-slot>

            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Citizen</th>
                        <th>PSID</th>
                        <th>Decision</th>
                        <th class="text-end pe-3">Examined At</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($myRecentDecisions ?? [] as $request)
                        @php /** @var \App\Models\MedicalRequest $request */ @endphp
                        <tr>
                            <td class="ps-3 align-middle fw-bold text-dark">
                                {{ $request->citizen?->full_name ? \Illuminate\Support\Str::title($request->citizen->full_name) : 'N/A' }}
                            </td>
                            <td class="align-middle font-monospace fs--2 text-700">{{ $request->psid }}</td>
                            <td class="align-middle">
                                <x-falcon.badge :variant="$request->status === 'passed' ? 'success' : 'danger'">
                                    {{ ucfirst($request->status) }}
                                </x-falcon.badge>
                            </td>
                            <td class="align-middle text-end pe-3 text-muted fs--2">
                                {{ $request->doctor_action_at ? $request->doctor_action_at->format('M d, Y h:i A') : 'N/A' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted fs--1">No examinations completed yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-falcon.table>
        </x-falcon.card>
    </div>
</div>

{{-- Doctor Dashboard Decision Confirmation Modal --}}
<div class="modal fade" id="doctorDashDecisionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="doctorDashDecisionForm" method="POST" action="" class="modal-content border-0 shadow-lg">
            @csrf
            @method('PUT')
            <input type="hidden" name="action" id="doctorDashDecisionAction" value="">

            <div class="modal-header py-3" id="doctorDashDecisionHeader">
                <h5 class="modal-title fw-bold text-white">
                    <i class="fas fa-stethoscope me-2"></i>Confirm Medical Examination Decision
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div class="text-center mb-3">
                    <span id="doctorDashDecisionBadge" class="badge fs-0 px-3 py-2 rounded-pill"></span>
                </div>
                <div class="p-3 rounded bg-100 border fs--1 mb-3">
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-600">Citizen Name</span>
                        <strong class="text-dark" id="dashModalCitizenName">—</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-600">CNIC</span>
                        <span class="font-monospace fw-semi-bold text-dark" id="dashModalCitizenCnic">—</span>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-600">PSID</span>
                        <span class="font-monospace fw-semi-bold text-700" id="dashModalRequestPsid">—</span>
                    </div>
                </div>
                <p class="mb-0 fs--2 text-600 text-center">
                    <i class="fas fa-info-circle me-1"></i>Please verify the citizen details above before confirming.
                </p>
            </div>

            <div class="modal-footer bg-light py-2 justify-content-between">
                <button type="button" class="btn btn-falcon-default btn-sm px-3" data-bs-dismiss="modal">
                    <i class="fas fa-arrow-left me-1"></i>Cancel
                </button>
                <button type="submit" id="doctorDashDecisionConfirmBtn" class="btn btn-sm px-4 fw-semi-bold">
                    Confirm
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('doctorDashDecisionModal');
    const form = document.getElementById('doctorDashDecisionForm');
    const actionInput = document.getElementById('doctorDashDecisionAction');
    const header = document.getElementById('doctorDashDecisionHeader');
    const badge = document.getElementById('doctorDashDecisionBadge');
    const confirmBtn = document.getElementById('doctorDashDecisionConfirmBtn');

    if (modal && form) {
        modal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            if (!btn) return;
            const action = btn.dataset.action;
            form.action = btn.dataset.url;
            actionInput.value = action;
            document.getElementById('dashModalCitizenName').textContent = btn.dataset.citizen;
            document.getElementById('dashModalCitizenCnic').textContent = btn.dataset.cnic;
            document.getElementById('dashModalRequestPsid').textContent = btn.dataset.psid;

            if (action === 'passed') {
                header.className = 'modal-header py-3 bg-success';
                badge.className = 'badge badge-soft-success text-success fs-0 px-3 py-2 rounded-pill';
                badge.innerHTML = '<i class="fas fa-check-circle me-1"></i> MARK AS PASSED (FIT FOR DRIVING)';
                confirmBtn.className = 'btn btn-success btn-sm px-4 fw-semi-bold';
                confirmBtn.innerHTML = '<i class="fas fa-check me-1"></i> Confirm Pass';
            } else {
                header.className = 'modal-header py-3 bg-danger';
                badge.className = 'badge badge-soft-danger text-danger fs-0 px-3 py-2 rounded-pill';
                badge.innerHTML = '<i class="fas fa-times-circle me-1"></i> MARK AS FAILED (UNFIT)';
                confirmBtn.className = 'btn btn-danger btn-sm px-4 fw-semi-bold';
                confirmBtn.innerHTML = '<i class="fas fa-times me-1"></i> Confirm Fail';
            }
            confirmBtn.disabled = false;
        });

        form.addEventListener('submit', function () {
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';
        });
    }
});
</script>
