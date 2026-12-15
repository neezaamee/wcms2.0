@extends('layouts.app')
@section('page-title', 'My Profile - ')

@section('cms-main-content')
{{-- Profile Hero Banner --}}
<div class="card mb-3 overflow-hidden shadow-sm border-0">
    {{-- Compact Cover Banner --}}
    <div style="height: 88px; background: linear-gradient(135deg, #1b3a6b 0%, #2c7be5 60%, #4e9af1 100%);"></div>

    <div class="card-body pt-0 pb-3 px-3 px-md-4">
        <div class="row align-items-end g-3">
            <div class="col-auto" style="margin-top: -46px;">
                @if($staff && $staff->photo)
                    <img
                        class="rounded-circle border border-3 border-white shadow-sm bg-white"
                        src="{{ asset('storage/' . $staff->photo) }}"
                        alt="{{ $user->name }}"
                        style="width: 84px; height: 84px; object-fit: cover;"
                    />
                @else
                    <div
                        class="rounded-circle border border-3 border-white shadow-sm bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-2"
                        style="width: 84px; height: 84px;"
                    >
                        {{ strtoupper($user->initials()) }}
                    </div>
                @endif
            </div>

            <div class="col-12 col-md pt-md-2">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h4 class="mb-0 fw-bold text-dark">{{ \Illuminate\Support\Str::title($user->name) }}</h4>
                    <span class="badge badge-soft-primary rounded-pill fs--2">
                        <span class="fas fa-user-shield me-1"></span>{{ $formattedRole }}
                    </span>
                    @if($user->hasVerifiedEmail())
                        <span class="badge badge-soft-success rounded-pill fs--2">
                            <span class="fas fa-check-circle me-1"></span>Verified
                        </span>
                    @else
                        <span class="badge badge-soft-warning rounded-pill fs--2">
                            <span class="fas fa-clock me-1"></span>Unverified Email
                        </span>
                    @endif
                </div>

                <div class="d-flex flex-wrap align-items-center gap-3 fs--1 text-600">
                    @if($staff?->rank || $staff?->designation)
                        <span>
                            <span class="fas fa-id-badge text-primary me-1"></span>
                            {{ $staff?->rank?->name ?? $staff?->designation?->name }}
                            @if($staff?->belt_no)
                                <span class="text-500">({{ $staff->belt_no }})</span>
                            @endif
                        </span>
                    @endif

                    @if($postingPlace)
                        <span>
                            <span class="fas fa-map-marker-alt text-danger me-1"></span>{{ $postingPlace }}
                        </span>
                    @endif

                    <span class="text-break">
                        <span class="fas fa-envelope text-info me-1"></span>{{ $user->email }}
                    </span>
                </div>
            </div>

            <div class="col-12 col-lg-auto text-lg-end border-top border-lg-top-0 pt-2 pt-lg-0">
                <div class="d-flex flex-wrap flex-lg-column gap-2 gap-lg-1 fs--2 text-600">
                    <div>
                        <span class="fas fa-calendar-alt text-primary me-1"></span>
                        Member Since: <strong class="text-800">{{ $user->created_at?->format('d M, Y') ?? 'N/A' }}</strong>
                    </div>
                    <div>
                        <span class="fas fa-sign-in-alt text-success me-1"></span>
                        Last Login:
                        <strong class="text-800">
                            {{ $lastLogin?->created_at ? $lastLogin->created_at->format('d M, Y h:i A') : 'Current Session' }}
                        </strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Main Content Grid --}}
<div class="row g-3 align-items-start">
    {{-- Left Column: Profile Info & Password --}}
    <div class="col-lg-8">
        <div class="card mb-3 shadow-sm border-0">
            <div class="card-header bg-light py-2 px-3 px-md-4 border-bottom d-flex align-items-center">
                <span class="fas fa-user-edit text-primary me-2"></span>
                <h6 class="mb-0 text-dark fw-bold">Profile Information</h6>
            </div>
            <div class="card-body p-3 p-md-4">
                <livewire:profile.update-profile-information-form />
            </div>
        </div>

        <div class="card mb-3 shadow-sm border-0">
            <div class="card-header bg-light py-2 px-3 px-md-4 border-bottom d-flex align-items-center">
                <span class="fas fa-lock text-warning me-2"></span>
                <h6 class="mb-0 text-dark fw-bold">Security &amp; Password</h6>
            </div>
            <div class="card-body p-3 p-md-4">
                <livewire:profile.update-password-form />
            </div>
        </div>
    </div>

    {{-- Right Column: Strictly Role-Aware Details & Activity --}}
    <div class="col-lg-4">
        @if($isAdmin)
            {{-- Administrative Access & Security Card --}}
            <div class="card mb-3 shadow-sm border-0">
                <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center">
                    <span class="fas fa-user-shield text-primary me-2"></span>
                    <h6 class="mb-0 text-dark fw-bold">Administrative Access</h6>
                </div>
                <div class="card-body p-3">
                    <ul class="list-group list-group-flush fs--1 mb-3">
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center gap-2">
                            <span class="text-600 text-nowrap">Assigned Roles</span>
                            <div class="text-end">
                                @foreach($user->roles as $r)
                                    <span class="badge badge-soft-primary fs--2">{{ ucwords(str_replace('_', ' ', $r->name)) }}</span>
                                @endforeach
                            </div>
                        </li>
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                            <span class="text-600 text-nowrap">Access Level</span>
                            <span class="fw-semi-bold text-success text-end">
                                {{ $user->hasRole('super_admin') ? 'Full System Access' : $permissionCount . ' Permissions' }}
                            </span>
                        </li>
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                            <span class="text-600 text-nowrap">Jurisdiction</span>
                            <span class="fw-semi-bold text-dark text-end">Global ({{ $postingPlace }})</span>
                        </li>
                        @if($user->cnic)
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                                <span class="text-600 text-nowrap">CNIC</span>
                                <span class="fw-semi-bold text-dark font-monospace text-end">{{ $user->cnic }}</span>
                            </li>
                        @endif
                        @if($lastLogin?->getExtraProperty('ip'))
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                                <span class="text-600 text-nowrap">Last Login IP</span>
                                <span class="fw-semi-bold text-dark font-monospace text-end">{{ $lastLogin->getExtraProperty('ip') }}</span>
                            </li>
                        @endif
                    </ul>

                    <div class="d-grid gap-2">
                        @if($user->hasRole('super_admin'))
                            <a href="{{ route('users.index') }}" class="btn btn-falcon-primary btn-sm text-start">
                                <span class="fas fa-users me-2"></span>Manage Users
                            </a>
                            <a href="{{ route('roles.index') }}" class="btn btn-falcon-info btn-sm text-start">
                                <span class="fas fa-key me-2"></span>Roles &amp; Permissions
                            </a>
                            <a href="{{ route('backups.index') }}" class="btn btn-falcon-success btn-sm text-start">
                                <span class="fas fa-database me-2"></span>Database Backups
                            </a>
                        @endif
                        <a href="{{ route('activity-logs.index') }}" class="btn btn-falcon-default btn-sm text-start">
                            <span class="fas fa-history me-2"></span>System Activity Logs
                        </a>
                    </div>
                </div>
            </div>

            @if($staff)
                {{-- Optional Staff Posting Details if Admin also has a Staff profile --}}
                <div class="card mb-3 shadow-sm border-0">
                    <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center">
                        <span class="fas fa-briefcase text-info me-2"></span>
                        <h6 class="mb-0 text-dark fw-bold">Official Staff Record</h6>
                    </div>
                    <div class="card-body p-3">
                        <ul class="list-group list-group-flush fs--1">
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                                <span class="text-600 text-nowrap">Belt No.</span>
                                <span class="fw-semi-bold text-dark font-monospace text-end">{{ $staff->belt_no ?: '—' }}</span>
                            </li>
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                                <span class="text-600 text-nowrap">Rank</span>
                                <span class="fw-semi-bold text-dark text-end">{{ $staff->rank?->name ?? '—' }}</span>
                            </li>
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                                <span class="text-600 text-nowrap">Phone</span>
                                <span class="fw-semi-bold text-dark text-end">{{ $staff->phone ?: '—' }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            @endif
        @elseif($isCitizenOnly)
            {{-- Citizen Details Card (Strictly for Citizen role only) --}}
            <div class="card mb-3 shadow-sm border-0">
                <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center">
                    <span class="fas fa-address-card text-info me-2"></span>
                    <h6 class="mb-0 text-dark fw-bold">Citizen Details</h6>
                </div>
                <div class="card-body p-3">
                    <ul class="list-group list-group-flush fs--1">
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                            <span class="text-600 text-nowrap">Full Name</span>
                            <span class="fw-semi-bold text-dark text-end">{{ \Illuminate\Support\Str::title($citizen?->full_name ?? $user->name) }}</span>
                        </li>
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                            <span class="text-600 text-nowrap">Father Name</span>
                            <span class="fw-semi-bold text-dark text-end">{{ $citizen?->father_name ? \Illuminate\Support\Str::title($citizen->father_name) : '—' }}</span>
                        </li>
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                            <span class="text-600 text-nowrap">CNIC</span>
                            <span class="fw-semi-bold text-dark font-monospace text-end">{{ $citizen?->cnic ?: ($user->cnic ?: '—') }}</span>
                        </li>
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                            <span class="text-600 text-nowrap">Phone</span>
                            <span class="fw-semi-bold text-dark text-end">{{ $citizen?->phone ?: '—' }}</span>
                        </li>
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                            <span class="text-600 text-nowrap">Gender</span>
                            <span class="fw-semi-bold text-dark text-capitalize text-end">{{ $citizen?->gender ?: '—' }}</span>
                        </li>
                    </ul>
                    @if($citizenStats)
                        <div class="row g-2 mt-2 pt-2 border-top text-center">
                            <div class="col-6">
                                <div class="p-2 rounded bg-100">
                                    <div class="fw-bold text-primary fs-0">{{ $citizenStats['medical_requests'] }}</div>
                                    <div class="fs--2 text-600">Medical Requests</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded bg-100">
                                    <div class="fw-bold text-warning fs-0">{{ $citizenStats['challans'] }}</div>
                                    <div class="fs--2 text-600">Traffic Challans</div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @else
            {{-- Official & Posting Details Card (For Department / Staff Roles) --}}
            <div class="card mb-3 shadow-sm border-0">
                <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center">
                    <span class="fas fa-briefcase text-primary me-2"></span>
                    <h6 class="mb-0 text-dark fw-bold">Official &amp; Posting Details</h6>
                </div>
                <div class="card-body p-3">
                    @if($staff)
                        <ul class="list-group list-group-flush fs--1">
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center gap-2">
                                <span class="text-600 text-nowrap">Status</span>
                                <span class="badge badge-soft-{{ $staff->status === 'active' ? 'success' : 'secondary' }} text-capitalize">{{ str_replace('_', ' ', $staff->status ?? 'active') }}</span>
                            </li>
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                                <span class="text-600 text-nowrap">Belt No.</span>
                                <span class="fw-semi-bold text-dark font-monospace text-end">{{ $staff->belt_no ?: '—' }}</span>
                            </li>
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                                <span class="text-600 text-nowrap">CNIC</span>
                                <span class="fw-semi-bold text-dark font-monospace text-end">{{ $staff->cnic ?: ($user->cnic ?: '—') }}</span>
                            </li>
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                                <span class="text-600 text-nowrap">Phone</span>
                                <span class="fw-semi-bold text-dark text-end">{{ $staff->phone ?: '—' }}</span>
                            </li>
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                                <span class="text-600 text-nowrap">Rank</span>
                                <span class="fw-semi-bold text-dark text-end">{{ $staff->rank?->name ?? '—' }}</span>
                            </li>
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                                <span class="text-600 text-nowrap">Current Posting</span>
                                <span class="fw-semi-bold text-primary text-end">{{ $postingPlace ?? 'Not Posted' }}</span>
                            </li>
                            @if($activePosting?->start_date)
                                <li class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                                    <span class="text-600 text-nowrap">Posted Since</span>
                                    <span class="fw-semi-bold text-dark text-end">{{ \Carbon\Carbon::parse($activePosting->start_date)->format('d M, Y') }}</span>
                                </li>
                            @endif
                        </ul>
                    @else
                        <div class="alert alert-warning py-2 px-3 mb-0 fs--1">
                            <span class="fas fa-exclamation-circle me-1"></span>
                            Your staff record is not linked yet. Contact your administrator to assign a posting.
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Recent Account Activity --}}
        <div class="card mb-3 shadow-sm border-0">
            <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <span class="fas fa-history text-secondary me-2"></span>
                    <h6 class="mb-0 text-dark fw-bold">Recent Account Activity</h6>
                </div>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush fs--1">
                    @forelse($recentActivities as $activity)
                        <li class="list-group-item px-3 py-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="fw-semi-bold text-800">{{ $activity->description }}</div>
                                <small class="text-500 fs--2 text-nowrap">{{ $activity->created_at?->diffForHumans() }}</small>
                            </div>
                            @if($activity->getExtraProperty('ip'))
                                <small class="text-500 fs--2 font-monospace">IP: {{ $activity->getExtraProperty('ip') }}</small>
                            @endif
                        </li>
                    @empty
                        <li class="list-group-item px-3 py-4 text-center text-muted fs--1">
                            No recent account activity recorded.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- Account Governance Notice --}}
        <div class="card border border-200 bg-100 shadow-none">
            <div class="card-body p-3 fs--2 text-600 d-flex align-items-start">
                <span class="fas fa-shield-alt text-primary me-2 mt-1"></span>
                <div>
                    <strong>Account Protection:</strong> Official accounts cannot be self-deleted to preserve audit trails. Contact your Super Administrator for account deactivation or posting changes.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
