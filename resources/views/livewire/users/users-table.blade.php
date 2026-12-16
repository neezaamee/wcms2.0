<x-falcon.card title="User Accounts" bodyClass="p-0">
    <x-slot name="headerActions">
        @can('users:create')
            <x-falcon.button href="{{ route('users.create') }}" variant="falcon-primary" size="sm" icon="fas fa-plus">
                New User
            </x-falcon.button>
        @endcan
    </x-slot>

    {{-- Quick Status Filter Pills & Search Panel --}}
    <div class="p-3 border-bottom bg-light">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2 pb-2 border-bottom">
            <span class="fs--2 text-600 fw-semi-bold me-1">Quick Filter:</span>
            <button type="button" wire:click="setStatusFilter('')"
                class="btn btn-sm py-0 px-2 fs--2 {{ $statusFilter === '' ? 'btn-primary' : 'btn-falcon-default' }}">
                All ({{ $stats['total'] ?? 0 }})
            </button>
            <button type="button" wire:click="setStatusFilter('active')"
                class="btn btn-sm py-0 px-2 fs--2 {{ $statusFilter === 'active' ? 'btn-success' : 'btn-falcon-default' }}">
                <span class="fas fa-check-circle me-1"></span>Active ({{ $stats['active'] ?? 0 }})
            </button>
            <button type="button" wire:click="setStatusFilter('inactive')"
                class="btn btn-sm py-0 px-2 fs--2 {{ $statusFilter === 'inactive' ? 'btn-danger' : 'btn-falcon-default' }}">
                <span class="fas fa-ban me-1"></span>Deactivated ({{ $stats['inactive'] ?? 0 }})
            </button>
            <button type="button" wire:click="setStatusFilter('unverified')"
                class="btn btn-sm py-0 px-2 fs--2 {{ $statusFilter === 'unverified' ? 'btn-warning' : 'btn-falcon-default' }}">
                <span class="fas fa-clock me-1"></span>Unverified ({{ $stats['unverified'] ?? 0 }})
            </button>
        </div>

        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <x-falcon.search-box placeholder="Search name, email, or CNIC..." wire:model.live.debounce.400ms="search" />
            </div>
            <div class="col-6 col-md-3">
                <select wire:model.live="roleFilter" class="form-select form-select-sm shadow-none">
                    <option value="">All Roles</option>
                    @foreach($roles as $roleName)
                        <option value="{{ $roleName }}">{{ ucwords(str_replace('_', ' ', $roleName)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select wire:model.live="statusFilter" class="form-select form-select-sm shadow-none">
                    <option value="">All Statuses</option>
                    <option value="active">Active Only</option>
                    <option value="inactive">Deactivated Only</option>
                    <option value="unverified">Unverified Email</option>
                </select>
            </div>
            @if($search || $roleFilter || $statusFilter)
                <div class="col-12 col-md-auto">
                    <button type="button" wire:click="resetFilters" class="btn btn-falcon-default btn-sm w-100">
                        <span class="fas fa-times text-danger me-1"></span>Clear
                    </button>
                </div>
            @endif
            <div class="col-auto ms-auto">
                <span wire:loading.delay class="badge badge-soft-primary fs--2">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Loading...
                </span>
            </div>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="mx-3 mt-3">
            <x-falcon.alert variant="success">
                {{ session('message') }}
            </x-falcon.alert>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="mx-3 mt-3">
            <x-falcon.alert variant="danger">
                {{ session('error') }}
            </x-falcon.alert>
        </div>
    @endif

    {{-- Table Component --}}
    <x-falcon.table>
        <thead class="bg-200 text-900">
            <tr>
                <th class="ps-3" style="width: 70px;" aria-sort="{{ $sortField === 'id' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                    <button type="button" wire:click="sortBy('id')" class="btn btn-link p-0 text-900 fw-bold text-decoration-none fs--1">
                        No. @if($sortField === 'id') <i class="fas fa-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i> @endif
                    </button>
                </th>
                <th aria-sort="{{ $sortField === 'name' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                    <button type="button" wire:click="sortBy('name')" class="btn btn-link p-0 text-900 fw-bold text-decoration-none fs--1">
                        User @if($sortField === 'name') <i class="fas fa-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i> @endif
                    </button>
                </th>
                <th aria-sort="{{ $sortField === 'email' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                    <button type="button" wire:click="sortBy('email')" class="btn btn-link p-0 text-900 fw-bold text-decoration-none fs--1">
                        Email @if($sortField === 'email') <i class="fas fa-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i> @endif
                    </button>
                </th>
                <th>Roles</th>
                <th aria-sort="{{ $sortField === 'is_active' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                    <button type="button" wire:click="sortBy('is_active')" class="btn btn-link p-0 text-900 fw-bold text-decoration-none fs--1">
                        Status @if($sortField === 'is_active') <i class="fas fa-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i> @endif
                    </button>
                </th>
                <th class="text-end pe-3">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $user)
                @php
                    $canManageTarget = $isSuperAdmin && $user->id !== auth()->id() && !$user->hasRole('super_admin');
                    $hasAnyAction = auth()->user()->can('users:view')
                        || auth()->user()->can('users:edit')
                        || (auth()->user()->can('users:delete') && $user->id !== auth()->id() && !$user->hasRole('super_admin'))
                        || $isSuperAdmin;
                @endphp
                <tr class="{{ !$user->is_active ? 'opacity-75 bg-100' : '' }}">
                    <td class="text-muted ps-3 align-middle">{{ ($users->currentPage() - 1) * $users->perPage() + $loop->iteration }}</td>
                    <td class="align-middle">
                        <div class="fw-bold text-dark">
                            {{ \Illuminate\Support\Str::title($user->name) }}
                            @if($user->id === auth()->id())
                                <span class="badge badge-soft-info fs--2 ms-1">You</span>
                            @endif
                        </div>
                        @if($user->cnic)
                            <small class="text-600 font-monospace fs--2">{{ $user->cnic }}</small>
                        @endif
                    </td>
                    <td class="align-middle">
                        <a href="mailto:{{ $user->email }}" class="text-700 fs--1">{{ $user->email }}</a>
                        <div>
                            @if($user->hasVerifiedEmail())
                                <span class="badge badge-soft-success fs--2 py-0 px-1"><i class="fas fa-check-circle me-1"></i>Verified</span>
                            @else
                                <span class="badge badge-soft-warning fs--2 py-0 px-1"><i class="fas fa-clock me-1"></i>Unverified</span>
                            @endif
                        </div>
                    </td>
                    <td class="align-middle">
                        @foreach ($user->getRoleNames() as $role)
                            <x-falcon.badge variant="primary">{{ ucwords(str_replace('_', ' ', $role)) }}</x-falcon.badge>
                        @endforeach
                    </td>
                    <td class="align-middle">
                        @if($user->is_active)
                            <span class="badge badge-soft-success fs--2">
                                <i class="fas fa-check-circle me-1"></i>Active
                            </span>
                        @else
                            <span class="badge badge-soft-danger fs--2">
                                <i class="fas fa-ban me-1"></i>Deactivated
                            </span>
                        @endif
                    </td>
                    <td class="text-end pe-3 align-middle white-space-nowrap">
                        @if($hasAnyAction)
                            <x-falcon.action-dropdown
                                :viewRoute="auth()->user()->can('users:view') ? route('users.show', $user->id) : null"
                                :editRoute="auth()->user()->can('users:edit') ? route('users.edit', $user->id) : null"
                                :deleteAction="(auth()->user()->can('users:delete') && $user->id !== auth()->id() && !$user->hasRole('super_admin')) ? 'confirmDelete(' . $user->id . ')' : null"
                            >
                                @if($isSuperAdmin)
                                    @if($canManageTarget)
                                        <button type="button" class="dropdown-item {{ $user->is_active ? 'text-warning' : 'text-success' }}"
                                            wire:click.prevent="confirmToggleStatus({{ $user->id }})">
                                            <span class="fas {{ $user->is_active ? 'fa-user-slash' : 'fa-user-check' }} me-2 fs--2"></span>
                                            {{ $user->is_active ? 'Deactivate User' : 'Activate User' }}
                                        </button>
                                    @endif

                                    @if(!$user->hasVerifiedEmail())
                                        <button type="button" class="dropdown-item text-info"
                                            wire:click.prevent="verifyUserEmail({{ $user->id }})">
                                            <span class="fas fa-envelope-open-text me-2 fs--2"></span>Verify Email
                                        </button>
                                    @endif

                                    <button type="button" class="dropdown-item text-800"
                                        wire:click.prevent="openResetPassword({{ $user->id }})">
                                        <span class="fas fa-key text-secondary me-2 fs--2"></span>Reset Password
                                    </button>
                                @endif
                            </x-falcon.action-dropdown>
                        @else
                            <span class="text-400 fs--2">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center p-4 text-muted">No users found matching your criteria.</td>
                </tr>
            @endforelse
        </tbody>
    </x-falcon.table>

    <x-slot name="footer">
        <x-falcon.pagination>
            {{ $users->links() }}
        </x-falcon.pagination>
    </x-slot>

    {{-- Deletion Confirmation Modal --}}
    <x-falcon.confirmation-modal
        :show="$confirmingUserDeletion"
        onCancel="$set('confirmingUserDeletion', false)"
        onConfirm="deleteUser"
        title="Confirm Deletion"
        confirmText="Delete Permanently"
        variant="danger"
        :message="'Are you sure you want to permanently delete ' . ($deleteUserName ?: 'this user account') . '? This action cannot be undone.'"
    />

    {{-- Activate / Deactivate Confirmation Modal --}}
    <x-falcon.confirmation-modal
        :show="$confirmingStatusToggle"
        onCancel="$set('confirmingStatusToggle', false)"
        onConfirm="toggleUserStatus"
        :title="$statusToggleAction === 'deactivate' ? 'Deactivate User Account' : 'Activate User Account'"
        :confirmText="$statusToggleAction === 'deactivate' ? 'Deactivate User' : 'Activate User'"
        :variant="$statusToggleAction === 'deactivate' ? 'warning' : 'success'"
        :message="$statusToggleAction === 'deactivate'
            ? 'Are you sure you want to deactivate ' . $statusToggleName . '? They will be immediately logged out and blocked from signing in.'
            : 'Are you sure you want to reactivate ' . $statusToggleName . ' so they can sign in again?'"
    />

    {{-- Super Admin Reset Password Modal --}}
    @if($showResetPasswordModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.45); z-index: 1055;" role="dialog" aria-modal="true" x-data @keydown.escape.window="$wire.set('showResetPasswordModal', false)">
            <div class="modal-dialog modal-dialog-centered">
                <form wire:submit="resetUserPassword" class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-primary py-2 px-3">
                        <h6 class="modal-title text-white fw-bold mb-0">
                            <span class="fas fa-key me-2"></span>Reset Password — {{ \Illuminate\Support\Str::title($resetPasswordUserName) }}
                        </h6>
                        <button type="button" class="btn-close btn-close-white" wire:click="$set('showResetPasswordModal', false)"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3" x-data="{ show: false }">
                            <label class="form-label fs--1 fw-semi-bold">New Password</label>
                            <div class="input-group input-group-sm">
                                <input :type="show ? 'text' : 'password'" wire:model="newPassword" class="form-control @error('newPassword') is-invalid @enderror" placeholder="Minimum 8 characters" required>
                                <button type="button" class="btn btn-light border text-600" @click="show = !show" tabindex="-1">
                                    <span class="fas" :class="show ? 'fa-eye-slash' : 'fa-eye'"></span>
                                </button>
                                @error('newPassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="mb-0" x-data="{ show: false }">
                            <label class="form-label fs--1 fw-semi-bold">Confirm New Password</label>
                            <div class="input-group input-group-sm">
                                <input :type="show ? 'text' : 'password'" wire:model="newPasswordConfirmation" class="form-control" placeholder="Re-type password" required>
                                <button type="button" class="btn btn-light border text-600" @click="show = !show" tabindex="-1">
                                    <span class="fas" :class="show ? 'fa-eye-slash' : 'fa-eye'"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-falcon-default btn-sm" wire:click="$set('showResetPasswordModal', false)">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled" wire:target="resetUserPassword">
                            <span wire:loading.remove wire:target="resetUserPassword"><span class="fas fa-save me-1"></span>Update Password</span>
                            <span wire:loading wire:target="resetUserPassword"><span class="spinner-border spinner-border-sm me-1"></span>Updating...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-falcon.card>
