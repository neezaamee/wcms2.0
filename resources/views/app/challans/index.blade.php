@extends('layouts.app')
@section('page-title', 'Issued Challans - ')
@section('cms-main-content')
@php
    $currentSort = request('sort', 'created_at');
    $currentDir = request('direction', 'desc');
    $allowedSorts = ['id', 'psid', 'vehicle_number', 'violator_name', 'violation_name', 'fine_amount', 'status', 'created_at'];
    $isAdminView = auth()->user()->hasRole(['super_admin', 'admin']);

    if (!in_array($currentSort, $allowedSorts)) {
        $currentSort = 'created_at';
    }

    if (!function_exists('sortUrl')) {
        function sortUrl($column, $currentSort, $currentDir) {
            $direction = ($currentSort === $column && $currentDir === 'asc') ? 'desc' : 'asc';
            return request()->fullUrlWithQuery([
                'sort' => $column,
                'direction' => $direction,
                'page' => 1
            ]);
        }
    }

    if (!function_exists('sortIcon')) {
        function sortIcon($column, $currentSort, $currentDir) {
            if ($currentSort !== $column) {
                return '<span class="fas fa-sort ms-1 text-600 fs--2"></span>';
            }
            return $currentDir === 'asc'
                ? '<span class="fas fa-sort-up ms-1 text-primary fs--2"></span>'
                : '<span class="fas fa-sort-down ms-1 text-primary fs--2"></span>';
        }
    }
@endphp
<div class="card mb-3 shadow-sm border-0">
    <div class="card-header bg-light">
        <div class="row align-items-center justify-content-between g-2">
            <div class="col-12 col-sm-auto d-flex align-items-center">
                <h5 class="fs-0 mb-0 text-nowrap py-1 d-flex align-items-center">
                    <span class="fas fa-receipt text-primary me-2"></span>Issued Challans
                    <span class="badge badge-soft-primary rounded-pill ms-2 fs--2">{{ $challans->total() }}</span>
                </h5>
            </div>
            <div class="col-12 col-sm-auto ms-auto text-end">
                <div class="d-flex flex-wrap align-items-center justify-content-sm-end gap-2">
                    <form action="{{ route('challans.index') }}" method="GET" class="d-flex flex-wrap align-items-center gap-2">
                        @if(request('sort'))
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                        @endif
                        @if(request('direction'))
                            <input type="hidden" name="direction" value="{{ request('direction') }}">
                        @endif
                        @if(request('filter'))
                            <input type="hidden" name="filter" value="{{ request('filter') }}">
                        @endif
                        <div class="position-relative">
                            <input class="form-control form-control-sm shadow-none search" type="search" name="search"
                                aria-label="Search challans by PSID, vehicle, violator, or officer"
                                placeholder="Search PSID, Vehicle, Violator..."
                                value="{{ request('search') }}" style="padding-right: 2rem;" />
                            <span class="fas fa-search position-absolute top-50 end-0 translate-middle-y me-2 text-600"></span>
                        </div>
                        <select name="per_page" aria-label="Results per page" class="form-select form-select-sm shadow-none w-auto" onchange="this.form.submit()">
                            <option value="20" {{ request('per_page', 50) == 20 ? 'selected' : '' }}>20 per page</option>
                            <option value="50" {{ request('per_page', 50) == 50 ? 'selected' : '' }}>50 per page</option>
                            <option value="100" {{ request('per_page', 50) == 100 ? 'selected' : '' }}>100 per page</option>
                        </select>
                    </form>
                    @if(request('search') || request('filter'))
                        <a href="{{ route('challans.index') }}" class="btn btn-falcon-default btn-sm" title="Reset Filters" aria-label="Reset Filters">
                            <span class="fas fa-times text-danger"></span>
                        </a>
                    @endif
                    <a href="{{ route('challans.create') }}" class="btn btn-falcon-primary btn-sm">
                        <span class="fas fa-plus" data-fa-transform="shrink-3 down-2"></span>
                        <span class="d-none d-sm-inline-block ms-1">Issue Challan</span>
                    </a>
                </div>
            </div>
        </div>
        @php $activeChallanFilter = request('filter', 'all'); @endphp
        <div class="d-flex flex-wrap align-items-center gap-2 mt-2 pt-2 border-top">
            <span class="fs--2 text-600 fw-semi-bold me-1">Filter:</span>
            <a href="{{ route('challans.index', array_filter(['search' => request('search'), 'per_page' => request('per_page')])) }}"
               class="btn btn-sm py-0 px-2 fs--2 {{ $activeChallanFilter === 'all' ? 'btn-primary' : 'btn-falcon-default' }}">
                All ({{ $stats['total'] ?? $challans->total() }})
            </a>
            <a href="{{ route('challans.index', array_filter(['filter' => 'unpaid', 'search' => request('search'), 'per_page' => request('per_page')])) }}"
               class="btn btn-sm py-0 px-2 fs--2 {{ $activeChallanFilter === 'unpaid' ? 'btn-danger' : 'btn-falcon-default' }}">
                Unpaid ({{ $stats['unpaid'] ?? 0 }})
            </a>
            <a href="{{ route('challans.index', array_filter(['filter' => 'paid', 'search' => request('search'), 'per_page' => request('per_page')])) }}"
               class="btn btn-sm py-0 px-2 fs--2 {{ $activeChallanFilter === 'paid' ? 'btn-success' : 'btn-falcon-default' }}">
                Paid ({{ $stats['paid'] ?? 0 }})
            </a>
            <a href="{{ route('challans.index', array_filter(['filter' => 'bounded', 'search' => request('search'), 'per_page' => request('per_page')])) }}"
               class="btn btn-sm py-0 px-2 fs--2 {{ $activeChallanFilter === 'bounded' ? 'btn-warning' : 'btn-falcon-default' }}">
                Bounded ({{ $stats['bounded'] ?? 0 }})
            </a>
            <a href="{{ route('challans.index', array_filter(['filter' => 'released', 'search' => request('search'), 'per_page' => request('per_page')])) }}"
               class="btn btn-sm py-0 px-2 fs--2 {{ $activeChallanFilter === 'released' ? 'btn-info' : 'btn-falcon-default' }}">
                Released ({{ $stats['released'] ?? 0 }})
            </a>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped table-hover align-middle mb-0 fs--1">
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="white-space-nowrap ps-3" style="width: 1%;">S.No</th>
                        <th class="white-space-nowrap" style="width: 1%;">
                            <a href="{!! sortUrl('psid', $currentSort, $currentDir) !!}" class="text-900 d-inline-flex align-items-center text-decoration-none">
                                PSID {!! sortIcon('psid', $currentSort, $currentDir) !!}
                            </a>
                        </th>
                        <th class="white-space-nowrap" style="width: 1%;">
                            <a href="{!! sortUrl('created_at', $currentSort, $currentDir) !!}" class="text-900 d-inline-flex align-items-center text-decoration-none">
                                Challan Date {!! sortIcon('created_at', $currentSort, $currentDir) !!}
                            </a>
                        </th>
                        <th class="white-space-nowrap" style="width: 1%;">
                            <a href="{!! sortUrl('vehicle_number', $currentSort, $currentDir) !!}" class="text-900 d-inline-flex align-items-center text-decoration-none">
                                Vehicle {!! sortIcon('vehicle_number', $currentSort, $currentDir) !!}
                            </a>
                        </th>
                        <th class="white-space-nowrap">
                            <a href="{!! sortUrl('violator_name', $currentSort, $currentDir) !!}" class="text-900 d-inline-flex align-items-center text-decoration-none">
                                Violator {!! sortIcon('violator_name', $currentSort, $currentDir) !!}
                            </a>
                        </th>
                        <th class="white-space-nowrap">
                            <a href="{!! sortUrl('violation_name', $currentSort, $currentDir) !!}" class="text-900 d-inline-flex align-items-center text-decoration-none">
                                Violation {!! sortIcon('violation_name', $currentSort, $currentDir) !!}
                            </a>
                        </th>
                        @if($isAdminView)
                            <th class="white-space-nowrap">Challaning Officer</th>
                        @endif
                        <th class="white-space-nowrap" style="width: 1%;">
                            <a href="{!! sortUrl('fine_amount', $currentSort, $currentDir) !!}" class="text-900 d-inline-flex align-items-center text-decoration-none">
                                Fine &amp; Payment {!! sortIcon('fine_amount', $currentSort, $currentDir) !!}
                            </a>
                        </th>
                        <th class="white-space-nowrap" style="width: 1%;">
                            <a href="{!! sortUrl('status', $currentSort, $currentDir) !!}" class="text-900 d-inline-flex align-items-center text-decoration-none">
                                Status {!! sortIcon('status', $currentSort, $currentDir) !!}
                            </a>
                        </th>
                        <th class="text-end pe-3 white-space-nowrap" style="width: 1%;">Actions</th>
                    </tr>
                </thead>
                <tbody class="list">
                    @forelse($challans as $challan)
                    <tr>
                        <td class="text-muted fw-bold ps-3 white-space-nowrap">{{ $loop->iteration + ($challans->currentPage() - 1) * $challans->perPage() }}</td>
                        <td class="white-space-nowrap">
                            <span class="badge badge-soft-secondary text-dark fs--2 font-monospace px-2 py-1 user-select-all" title="Click to select PSID">{{ $challan->psid }}</span>
                        </td>
                        <td class="white-space-nowrap">
                            <div class="fw-semi-bold text-900">{{ $challan->created_at?->format('d/m/Y') ?? 'N/A' }}</div>
                            <small class="text-600 fs--2">{{ $challan->created_at?->format('h:i A') ?? '' }}</small>
                        </td>
                        <td class="white-space-nowrap">
                            <span class="badge badge-soft-primary text-primary fs--2 me-1">{{ $challan->vehicle_type }}</span>
                            <div class="text-dark fw-bold text-uppercase mt-1">{{ strtoupper($challan->vehicle_number) }}</div>
                            @if($challan->dumpingPoint)
                                <small class="text-600 fs--2"><i class="fas fa-map-pin me-1"></i>{{ $challan->dumpingPoint->name }}</small>
                            @endif
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ \Illuminate\Support\Str::title($challan->violator_name) }}</div>
                            <small class="text-600 font-monospace">{{ $challan->violator_cnic }}</small>
                        </td>
                        <td>
                            <small class="text-truncate d-block fw-semi-bold text-800" style="max-width: 220px;" title="{{ $challan->violation_name }}">
                                {{ $challan->violation_name }}
                            </small>
                            @if($challan->pickUpPoint)
                                <small class="text-600 fs--2">Pick-up: {{ $challan->pickUpPoint->name }}</small>
                            @endif
                        </td>
                        @if($isAdminView)
                            <td class="white-space-nowrap">
                                @if($challan->officer)
                                    <div class="fw-semi-bold text-900">{{ \Illuminate\Support\Str::title($challan->officer->name) }}</div>
                                    @if($challan->officer->staff?->rank)
                                        <small class="text-600 fs--2">{{ $challan->officer->staff->rank->name }}</small>
                                    @endif
                                @else
                                    <span class="text-600 fs--2">—</span>
                                @endif
                            </td>
                        @endif
                        <td class="white-space-nowrap">
                            <div class="text-dark fw-bold">{{ number_format($challan->fine_amount) }} PKR</div>
                            @if($challan->payment_status === 'paid')
                                @php $paidTimestamp = $challan->latestPayment?->paid_at ?? $challan->updated_at; @endphp
                                <span class="badge badge-soft-success text-success fs--2">
                                    <i class="fas fa-check-circle me-1"></i>Paid
                                </span>
                                @if($paidTimestamp)
                                    <div class="text-600 fs--2 mt-1">
                                        {{ $paidTimestamp->format('d/m/Y h:i A') }}
                                    </div>
                                @endif
                            @else
                                <span class="badge badge-soft-danger text-danger fs--2">
                                    <i class="fas fa-clock me-1"></i>Unpaid
                                </span>
                            @endif
                        </td>
                        <td class="white-space-nowrap">
                            @php
                                $statusColor = 'secondary';
                                if($challan->status == 'pending') $statusColor = 'warning';
                                elseif($challan->status == 'paid') $statusColor = 'info';
                                elseif($challan->status == 'released') $statusColor = 'success';
                            @endphp
                            <span class="badge badge-soft-{{ $statusColor }} text-{{ $statusColor }} fs--2">{{ ucfirst($challan->status) }}</span>
                            @if($challan->released_at)
                                <div class="text-600 fs--2 mt-1">{{ $challan->released_at->format('d/m/Y h:i A') }}</div>
                            @endif
                        </td>
                        <td class="text-end pe-3 white-space-nowrap">
                            <div class="d-inline-flex align-items-center gap-1">
                                <a href="{{ route('challans.show', $challan->id) }}" class="btn btn-falcon-default btn-sm px-2 py-1" title="View Challan Details" aria-label="View Challan Details">
                                    <i class="fas fa-eye text-info"></i>
                                </a>

                                @if($challan->status == 'pending')
                                    <button type="button" class="btn btn-falcon-default btn-sm px-2 py-1" data-bs-toggle="modal" data-bs-target="#paymentModal{{ $challan->id }}" title="Verify Payment" aria-label="Verify Payment">
                                        <i class="fas fa-check-circle text-success"></i>
                                    </button>
                                @elseif($challan->status == 'paid')
                                    <a href="{{ route('impound.release.form', $challan->id) }}" class="btn btn-falcon-default btn-sm px-2 py-1" title="Release Vehicle" aria-label="Release Vehicle">
                                        <i class="fas fa-car-side text-primary"></i>
                                    </a>
                                @endif

                                @if(auth()->user()->hasRole('super_admin') && $challan->isUnpaid())
                                    <form action="{{ route('challans.destroy', $challan) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this challan?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-falcon-default btn-sm px-2 py-1" title="Delete Challan" aria-label="Delete Challan">
                                            <i class="fas fa-trash-alt text-danger"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <!-- Payment Modal -->
                            <div class="modal fade" id="paymentModal{{ $challan->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered" role="document">
                                    <form action="{{ route('challans.validate-payment', $challan) }}" method="POST">
                                        @csrf
                                        <div class="modal-content border-0 shadow-lg">
                                            <div class="modal-header bg-success text-white">
                                                <h5 class="modal-title text-white"><span class="fas fa-check-circle me-2"></span>Verify Payment: #{{ $challan->psid }}</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body p-4 text-start">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold" for="tx_{{ $challan->id }}">Transaction Reference ID</label>
                                                    <input type="text" id="tx_{{ $challan->id }}" name="transaction_id" class="form-control" required placeholder="Enter bank or app transaction ID">
                                                    <div class="form-text mt-2 text-600">Verify the transaction from your bank portal before marking as paid.</div>
                                                </div>
                                            </div>
                                            <div class="modal-footer bg-light">
                                                <button type="button" class="btn btn-falcon-default btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-success btn-sm">Confirm &amp; Mark Paid</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $isAdminView ? 10 : 9 }}" class="text-center p-5 text-muted">
                            <i class="fas fa-receipt fa-2x mb-3 d-block opacity-25"></i>
                            No challans found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($challans->hasPages())
        <div class="card-footer bg-light py-2">
            {{ $challans->appends(request()->query())->links() }}
        </div>
    @endif
</div>
@endsection
