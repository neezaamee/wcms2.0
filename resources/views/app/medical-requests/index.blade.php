@extends('layouts.app')
@section('page-title', 'Medical Requests - ')

@section('cms-main-content')
<div class="card mb-3">
    <div class="card-header bg-light">
        <div class="row align-items-center justify-content-between g-2">
            <div class="col-12 col-sm-auto d-flex align-items-center">
                <h5 class="fs-0 mb-0 text-nowrap py-1 d-flex align-items-center">
                    <span class="fas fa-file-medical text-primary me-2"></span>Medical Requests
                    <span class="badge badge-soft-primary rounded-pill ms-2 fs--2">{{ $requests->total() }}</span>
                </h5>
            </div>
            <div class="col-12 col-sm-auto ms-auto text-end">
                <div class="d-flex flex-wrap align-items-center justify-content-sm-end gap-2">
                    <form action="{{ route('medical-requests.index') }}" method="GET" class="position-relative flex-grow-1 flex-sm-grow-0">
                        @if(request('filter'))
                            <input type="hidden" name="filter" value="{{ request('filter') }}">
                        @endif
                        <input class="form-control form-control-sm shadow-none search pe-4" type="search" name="search" aria-label="Search medical requests by PSID, Citizen, or CNIC" placeholder="Search PSID, Citizen, CNIC..." value="{{ request('search') }}" />
                        <span class="fas fa-search position-absolute top-50 end-0 translate-middle-y me-2 text-600"></span>
                    </form>
                    @if(request('search') || request('filter'))
                        <a href="{{ route('medical-requests.index') }}" class="btn btn-falcon-default btn-sm" title="Reset Filters" aria-label="Reset Filters">
                            <span class="fas fa-times text-danger"></span>
                        </a>
                    @endif
                    @can('medical-requests:create')
                        <a href="{{ route('medical-requests.create') }}" class="btn btn-falcon-primary btn-sm">
                            <span class="fas fa-plus" data-fa-transform="shrink-3 down-2"></span>
                            <span class="d-none d-sm-inline-block ms-1">Create Request</span>
                        </a>
                    @endcan
                </div>
            </div>
        </div>
        {{-- Quick Filter Pills --}}
        @php $activeFilter = request('filter', 'all'); @endphp
        <div class="d-flex flex-wrap align-items-center gap-2 mt-2 pt-2 border-top">
            <span class="fs--2 text-600 fw-semi-bold me-1">Filter:</span>
            <a href="{{ route('medical-requests.index', array_filter(['search' => request('search')])) }}"
               class="btn btn-sm py-0 px-2 fs--2 {{ $activeFilter === 'all' ? 'btn-primary' : 'btn-falcon-default' }}">
                All
            </a>
            <a href="{{ route('medical-requests.index', array_filter(['filter' => 'ready', 'search' => request('search')])) }}"
               class="btn btn-sm py-0 px-2 fs--2 {{ $activeFilter === 'ready' ? 'btn-info' : 'btn-falcon-default' }}">
                <span class="fas fa-stethoscope me-1"></span>Ready for Doctor
            </a>
            <a href="{{ route('medical-requests.index', array_filter(['filter' => 'passed', 'search' => request('search')])) }}"
               class="btn btn-sm py-0 px-2 fs--2 {{ $activeFilter === 'passed' ? 'btn-success' : 'btn-falcon-default' }}">
                <span class="fas fa-check-circle me-1"></span>Passed
            </a>
            <a href="{{ route('medical-requests.index', array_filter(['filter' => 'failed', 'search' => request('search')])) }}"
               class="btn btn-sm py-0 px-2 fs--2 {{ $activeFilter === 'failed' ? 'btn-danger' : 'btn-falcon-default' }}">
                <span class="fas fa-times-circle me-1"></span>Failed
            </a>
            <a href="{{ route('medical-requests.index', array_filter(['filter' => 'unpaid', 'search' => request('search')])) }}"
               class="btn btn-sm py-0 px-2 fs--2 {{ $activeFilter === 'unpaid' ? 'btn-warning' : 'btn-falcon-default' }}">
                <span class="fas fa-clock me-1"></span>Unpaid
            </a>
        </div>
    </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show m-3 mb-0" role="alert">
                <div class="d-flex align-items-center">
                    <span class="fas fa-check-circle me-2 fs-0"></span>
                    <div>{{ session('success') }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show m-3 mb-0" role="alert">
                <div class="d-flex align-items-center">
                    <span class="fas fa-exclamation-circle me-2 fs-0"></span>
                    <div>{{ session('error') }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

    <div class="card-body p-0">
        <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped table-hover align-middle mb-0 fs--1">
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="white-space-nowrap ps-3" style="width: 1%;">No.</th>
                        <th>Citizen</th>
                        <th>Medical Center</th>
                        <th class="white-space-nowrap">PSID</th>
                        <th class="white-space-nowrap">Date</th>
                        @if(auth()->user()->hasRole('super_admin'))
                            <th class="white-space-nowrap">Generated By</th>
                        @endif
                        <th class="white-space-nowrap">Payment</th>
                        <th class="white-space-nowrap">Status</th>
                        <th class="white-space-nowrap">Doctor</th>
                        <th class="text-end pe-3 white-space-nowrap" style="width: 1%;">Actions</th>
                    </tr>
                </thead>
                <tbody class="list">
                    @forelse($requests as $request)
                        <tr>
                            <td class="text-muted fw-bold ps-3 white-space-nowrap">{{ $loop->iteration + ($requests->currentPage() - 1) * $requests->perPage() }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ $request->citizen?->full_name ? \Illuminate\Support\Str::title($request->citizen->full_name) : 'N/A' }}</div>
                                <div class="d-flex align-items-center gap-2 mt-1">
                                    <small class="text-600 font-monospace">{{ $request->citizen->cnic ?? '' }}</small>
                                    {{--@if($request->citizen?->phone)
                                        <small class="text-muted"><i class="fas fa-phone-alt me-1 text-400"></i>{{ $request->citizen->phone }}</small>
                                    @endif--}}
                                </div>
                            </td>
                            <td>
                                <div class="fw-semi-bold text-dark">{{ $request->medicalCenter->name ?? 'N/A' }}</div>
                                {{--@if($request->medicalCenter?->circle)
                                    <small class="text-500"><i class="fas fa-map-marker-alt me-1 text-400"></i>{{ $request->medicalCenter->circle->name }}</small>
                                @endif--}}
                            </td>
                            <td class="white-space-nowrap">
                                <span class="badge badge-soft-secondary text-dark fs--2 font-monospace px-2 py-1 user-select-all" title="PSID: Click to copy">{{ $request->psid }}</span>
                            </td>
                            <td class="white-space-nowrap">
                                <div class="fw-semi-bold text-900">{{ $request->created_at?->format('d/m/Y') }}</div>
                                <small class="text-600 fs--2">{{ $request->created_at?->format('h:i A') }}</small>
                            </td>
                            @if(auth()->user()->hasRole('super_admin'))
                                <td class="white-space-nowrap">
                                    @if($request->creator)
                                        <div class="fw-semi-bold text-900">
                                            {{ $request->creator->name }}
                                        </div>
                                        <small class="text-500 fs--2 d-block">
                                            @if($request->creator->roles->isNotEmpty())
                                                <span class="text-muted">{{ ucwords(str_replace('_', ' ', $request->creator->roles->first()->name)) }}</span>
                                            @endif
                                <br><span class="text-muted">{{ $request->creator->email }}</span>
                                        </small>
                                    @else
                                        <span class="badge badge-soft-secondary text-500 fs--2"><i class="fas fa-user me-1"></i>Self / Citizen</span>
                                    @endif
                                </td>
                            @endif
                            <td class="white-space-nowrap">
                                @if($request->payment_status === 'paid')
                                    <span class="badge badge-soft-success text-success fs--2">
                                        <i class="fas fa-check-circle me-1"></i>Paid
                                    </span>
                                @else
                                    <span class="badge badge-soft-danger text-danger fs--2">
                                        <i class="fas fa-clock me-1"></i>Unpaid
                                    </span>
                                @endif
                            </td>
                            <td class="white-space-nowrap">
                                @if($request->status === 'passed')
                                    <span class="badge badge-soft-success text-success fs--2">
                                        <i class="fas fa-check-double me-1"></i>Passed
                                    </span>
                                @elseif($request->status === 'failed')
                                    <span class="badge badge-soft-danger text-danger fs--2">
                                        <i class="fas fa-times-circle me-1"></i>Failed
                                    </span>
                                @else
                                    <span class="badge badge-soft-warning text-warning fs--2">
                                        <i class="fas fa-hourglass-half me-1"></i>Pending
                                    </span>
                                @endif
                            </td>
                            <td class="white-space-nowrap">
                                @if($request->doctorActionBy)
                                    <div class="fw-semi-bold text-900">{{ \Illuminate\Support\Str::title($request->doctorActionBy->name) }}</div>
                                    @if($request->doctor_action_at)
                                        <small class="text-600 fs--2">{{ $request->doctor_action_at->format('d/m/Y h:i A') }}</small>
                                    @endif
                                @else
                                    <span class="text-600 fs--2">—</span>
                                @endif
                            </td>
                            <td class="text-end pe-3 white-space-nowrap">
                                <div class="d-inline-flex align-items-center gap-2">
                                    {{-- Doctor Exam Decision Buttons (Clear, Spaced, Confirmation Modal) --}}
                                    @role('doctor')
                                        @if ($request->payment_status === 'paid' && $request->status === 'pending')
                                            <div class="d-inline-flex align-items-center gap-2 me-1 pe-2 border-end">
                                                <button
                                                    type="button"
                                                    class="btn btn-success btn-sm px-2 py-1 fs--2 fw-semi-bold doctor-decision-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#doctorDecisionModal"
                                                    data-url="{{ route('medical-requests.update', $request->id) }}"
                                                    data-action="passed"
                                                    data-citizen="{{ $request->citizen?->full_name ? \Illuminate\Support\Str::title($request->citizen->full_name) : 'N/A' }}"
                                                    data-cnic="{{ $request->citizen->cnic ?? 'N/A' }}"
                                                    data-psid="{{ $request->psid }}"
                                                    title="Mark Candidate as Passed (Fit)"
                                                >
                                                    <i class="fas fa-check me-1"></i>Pass
                                                </button>
                                                <button
                                                    type="button"
                                                    class="btn btn-outline-danger btn-sm px-2 py-1 fs--2 fw-semi-bold doctor-decision-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#doctorDecisionModal"
                                                    data-url="{{ route('medical-requests.update', $request->id) }}"
                                                    data-action="failed"
                                                    data-citizen="{{ $request->citizen?->full_name ? \Illuminate\Support\Str::title($request->citizen->full_name) : 'N/A' }}"
                                                    data-cnic="{{ $request->citizen->cnic ?? 'N/A' }}"
                                                    data-psid="{{ $request->psid }}"
                                                    title="Mark Candidate as Failed (Unfit)"
                                                >
                                                    <i class="fas fa-times me-1"></i>Fail
                                                </button>
                                            </div>
                                        @endif
                                    @endrole

                                    {{-- View Details --}}
                                    <a href="{{ route('medical-requests.show', $request->id) }}" class="btn btn-falcon-default btn-sm px-2 py-1" title="View Request Details">
                                        <i class="fas fa-eye text-info"></i>
                                    </a>

                                    {{-- PRIMARY: Direct Browser Print Thermal Receipt (80mm) --}}
                                    <a href="{{ route('medical-requests.thermal', $request->id) }}?print=1" target="_blank" class="btn btn-falcon-default btn-sm px-2 py-1" title="Print Thermal Receipt (80mm)">
                                        <i class="fas fa-print text-primary"></i>
                                    </a>

                                    @if ($request->payment_status === 'unpaid')
                                        @can('payments:process')
                                        <a href="{{ route('payments.create', $request->psid) }}" class="btn btn-falcon-default btn-sm px-2 py-1" title="Pay Now">
                                            <i class="fas fa-credit-card text-success"></i>
                                        </a>
                                        @endcan
                                    @endif

                                    {{-- Other Options Dropdown --}}
                                    <div class="dropdown font-sans-serif d-inline">
                                        <button class="btn btn-falcon-default btn-sm px-2 py-1 dropdown-toggle btn-reveal" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Other Formats &amp; Actions">
                                            <i class="fas fa-ellipsis-v text-600"></i>
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-end border py-1 shadow-sm">
                                            <h6 class="dropdown-header fs--2 text-uppercase text-500 py-1">Receipts &amp; Slips</h6>
                                            <a class="dropdown-item fs--1 py-1" href="{{ route('medical-requests.thermal.download', $request->id) }}">
                                                <i class="fas fa-receipt text-primary me-2"></i>Download Thermal PDF (80mm)
                                            </a>
                                            <a class="dropdown-item fs--1 py-1" href="{{ route('medical-requests.voucher', $request->id) }}" target="_blank">
                                                <i class="fas fa-file-alt text-secondary me-2"></i>A4 Challan Slip (Browser)
                                            </a>
                                            <a class="dropdown-item fs--1 py-1" href="{{ route('medical-requests.voucher.download', $request->id) }}">
                                                <i class="fas fa-file-pdf text-danger me-2"></i>Download A4 Voucher (PDF)
                                            </a>

                                            @if($request->payment_status === 'paid' && $request->latestPayment)
                                                <div class="dropdown-divider my-1"></div>
                                                <h6 class="dropdown-header fs--2 text-uppercase text-500 py-1">Payment Records</h6>
                                                <a class="dropdown-item fs--1 py-1" href="{{ route('payments.receipt.download', $request->latestPayment->id) }}">
                                                    <i class="fas fa-file-invoice text-success me-2"></i>Standard PDF Receipt
                                                </a>
                                                <a class="dropdown-item fs--1 py-1" href="{{ route('payments.success', $request->latestPayment->id) }}">
                                                    <i class="fas fa-check-circle text-info me-2"></i>Payment Details
                                                </a>
                                            @endif

                                            @if(auth()->user()->hasRole('super_admin') && $request->isUnpaid())
                                                <div class="dropdown-divider my-1"></div>
                                                <form action="{{ route('medical-requests.destroy', $request->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this medical request?');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="dropdown-item fs--1 py-1 text-danger">
                                                        <i class="fas fa-trash-alt me-2"></i>Delete Request
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->hasRole('super_admin') ? 10 : 9 }}" class="text-center p-5 text-muted">
                                <i class="fas fa-notes-medical fa-2x mb-3 d-block opacity-25"></i>
                                No medical requests found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($requests->hasPages())
        <div class="card-footer bg-light py-2">
            <x-falcon.pagination>
                {{ $requests->appends(request()->query())->links() }}
            </x-falcon.pagination>
        </div>
    @endif
</div>

@role('doctor')
{{-- Doctor Decision Confirmation Modal --}}
<div class="modal fade" id="doctorDecisionModal" tabindex="-1" aria-labelledby="doctorDecisionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="doctorDecisionForm" method="POST" action="" class="modal-content border-0 shadow-lg">
            @csrf
            @method('PUT')
            <input type="hidden" name="action" id="doctorDecisionAction" value="">

            <div class="modal-header py-3" id="doctorDecisionHeader">
                <h5 class="modal-title fw-bold text-white" id="doctorDecisionModalLabel">
                    <i class="fas fa-stethoscope me-2"></i>Confirm Medical Examination Decision
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div class="text-center mb-3">
                    <span id="doctorDecisionBadge" class="badge fs-0 px-3 py-2 rounded-pill"></span>
                </div>

                <div class="p-3 rounded bg-100 border fs--1 mb-3">
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-600">Citizen Name</span>
                        <strong class="text-dark" id="modalCitizenName">—</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-600">CNIC</span>
                        <span class="font-monospace fw-semi-bold text-dark" id="modalCitizenCnic">—</span>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-600">PSID</span>
                        <span class="font-monospace fw-semi-bold text-700" id="modalRequestPsid">—</span>
                    </div>
                </div>

                <p class="mb-0 fs--2 text-600 text-center">
                    <i class="fas fa-info-circle me-1"></i>Please double-check the citizen details above before confirming your decision.
                </p>
            </div>

            <div class="modal-footer bg-light py-2 justify-content-between">
                <button type="button" class="btn btn-falcon-default btn-sm px-3" data-bs-dismiss="modal">
                    <i class="fas fa-arrow-left me-1"></i>Cancel
                </button>
                <button type="submit" id="doctorDecisionConfirmBtn" class="btn btn-sm px-4 fw-semi-bold">
                    Confirm
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('doctorDecisionModal');
    const form = document.getElementById('doctorDecisionForm');
    const actionInput = document.getElementById('doctorDecisionAction');
    const header = document.getElementById('doctorDecisionHeader');
    const badge = document.getElementById('doctorDecisionBadge');
    const confirmBtn = document.getElementById('doctorDecisionConfirmBtn');

    if (modal && form) {
        modal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            if (!btn) return;

            const action = btn.dataset.action;
            form.action = btn.dataset.url;
            actionInput.value = action;

            document.getElementById('modalCitizenName').textContent = btn.dataset.citizen;
            document.getElementById('modalCitizenCnic').textContent = btn.dataset.cnic;
            document.getElementById('modalRequestPsid').textContent = btn.dataset.psid;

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
@endrole
@endsection
