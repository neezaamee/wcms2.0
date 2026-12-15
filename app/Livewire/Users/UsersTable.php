<?php

namespace App\Livewire\Users;

use App\Models\Challan;
use App\Models\MedicalRequest;
use App\Models\User;
use App\Models\Warning;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class UsersTable extends Component
{
    use WithPagination;

    public $search = '';
    public $roleFilter = '';
    public $statusFilter = '';
    public $sortField = 'name';
    public $sortDirection = 'asc';

    // Delete Modal
    public $confirmingUserDeletion = false;
    public $deleteId = null;
    public $deleteUserName = '';

    // Activate / Deactivate Modal
    public $confirmingStatusToggle = false;
    public $statusToggleId = null;
    public $statusToggleName = '';
    public $statusToggleAction = '';

    // Reset Password Modal
    public $showResetPasswordModal = false;
    public $resetPasswordUserId = null;
    public $resetPasswordUserName = '';
    public $newPassword = '';
    public $newPasswordConfirmation = '';

    protected $paginationTheme = 'bootstrap';
    protected $queryString = ['search', 'roleFilter', 'statusFilter'];

    private const ALLOWED_SORT_FIELDS = ['id', 'name', 'email', 'is_active'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingRoleFilter()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function setStatusFilter(string $status)
    {
        $this->statusFilter = $this->statusFilter === $status ? '' : $status;
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->reset(['search', 'roleFilter', 'statusFilter']);
        $this->resetPage();
    }

    public function sortBy($field)
    {
        if (! in_array($field, self::ALLOWED_SORT_FIELDS, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function confirmToggleStatus($id)
    {
        if (! Auth::user()->hasRole('super_admin')) {
            abort(403);
        }

        $user = User::find($id);
        if (! $user) {
            return;
        }

        if ($user->id === Auth::id()) {
            session()->flash('error', 'You cannot deactivate your own account.');
            return;
        }

        if ($user->hasRole('super_admin')) {
            session()->flash('error', 'Super Admin accounts cannot be deactivated here.');
            return;
        }

        $this->statusToggleId = $user->id;
        $this->statusToggleName = $user->name;
        $this->statusToggleAction = $user->is_active ? 'deactivate' : 'activate';
        $this->confirmingStatusToggle = true;
    }

    public function toggleUserStatus()
    {
        if (! Auth::user()->hasRole('super_admin')) {
            abort(403);
        }

        $user = User::find($this->statusToggleId);
        if (! $user || $user->id === Auth::id() || $user->hasRole('super_admin')) {
            $this->reset(['confirmingStatusToggle', 'statusToggleId', 'statusToggleName', 'statusToggleAction']);
            return;
        }

        $newState = ! $user->is_active;
        $user->update(['is_active' => $newState]);

        activity()
            ->causedBy(Auth::user())
            ->performedOn($user)
            ->log($newState ? 'Activated User Account' : 'Deactivated User Account');

        session()->flash(
            'message',
            $newState
                ? "User \"{$user->name}\" has been activated."
                : "User \"{$user->name}\" has been deactivated and blocked from logging in."
        );

        $this->reset(['confirmingStatusToggle', 'statusToggleId', 'statusToggleName', 'statusToggleAction']);
    }

    public function verifyUserEmail($id)
    {
        if (! Auth::user()->hasRole('super_admin')) {
            abort(403);
        }

        $user = User::find($id);
        if ($user && ! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now()])->save();

            activity()
                ->causedBy(Auth::user())
                ->performedOn($user)
                ->log('Manually Verified User Email');

            session()->flash('message', "Email verified for \"{$user->name}\".");
        }
    }

    public function openResetPassword($id)
    {
        if (! Auth::user()->hasRole('super_admin')) {
            abort(403);
        }

        $user = User::find($id);
        if (! $user) {
            return;
        }

        $this->resetPasswordUserId = $user->id;
        $this->resetPasswordUserName = $user->name;
        $this->reset(['newPassword', 'newPasswordConfirmation']);
        $this->resetValidation();
        $this->showResetPasswordModal = true;
    }

    public function resetUserPassword()
    {
        if (! Auth::user()->hasRole('super_admin')) {
            abort(403);
        }

        $this->validate([
            'newPassword' => ['required', 'string', 'min:8', 'same:newPasswordConfirmation'],
        ], [
            'newPassword.same' => 'The password confirmation does not match.',
        ]);

        $user = User::find($this->resetPasswordUserId);
        if ($user) {
            $user->update(['password' => Hash::make($this->newPassword)]);

            activity()
                ->causedBy(Auth::user())
                ->performedOn($user)
                ->log('Super Admin Reset User Password');

            session()->flash('message', "Password updated successfully for \"{$user->name}\".");
        }

        $this->reset(['showResetPasswordModal', 'resetPasswordUserId', 'resetPasswordUserName', 'newPassword', 'newPasswordConfirmation']);
    }

    public function confirmDelete($id)
    {
        $this->authorize('users:delete');
        $user = User::find($id);
        if (! $user) {
            return;
        }

        if ($user->id === Auth::id()) {
            session()->flash('error', 'You cannot delete your own account.');
            return;
        }

        if ($user->hasRole('super_admin')) {
            session()->flash('error', 'Super Admin accounts cannot be deleted.');
            return;
        }

        $this->confirmingUserDeletion = true;
        $this->deleteId = $user->id;
        $this->deleteUserName = $user->name;
    }

    public function deleteUser()
    {
        $this->authorize('users:delete');
        if (! $this->deleteId) {
            return;
        }

        $user = User::find($this->deleteId);
        if (! $user || $user->id === Auth::id() || $user->hasRole('super_admin')) {
            $this->reset(['confirmingUserDeletion', 'deleteId', 'deleteUserName']);
            return;
        }

        if (Challan::where('officer_id', $user->id)->exists()) {
            session()->flash('error', 'Cannot delete user because they are associated with existing challans. Deactivate the account instead.');
            $this->reset(['confirmingUserDeletion', 'deleteId', 'deleteUserName']);
            return;
        }

        if (Warning::where('officer_id', $user->id)->exists()) {
            session()->flash('error', 'Cannot delete user because they are associated with existing warnings. Deactivate the account instead.');
            $this->reset(['confirmingUserDeletion', 'deleteId', 'deleteUserName']);
            return;
        }

        if (MedicalRequest::where('created_by', $user->id)->orWhere('doctor_action_by', $user->id)->exists()) {
            session()->flash('error', 'Cannot delete user because they are associated with medical requests. Deactivate the account instead.');
            $this->reset(['confirmingUserDeletion', 'deleteId', 'deleteUserName']);
            return;
        }

        try {
            $user->delete();
            session()->flash('message', 'User deleted successfully.');
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to delete user. Deactivate the account instead to preserve audit trails.');
        }

        $this->reset(['confirmingUserDeletion', 'deleteId', 'deleteUserName']);
    }

    public function render()
    {
        $isSuperAdmin = Auth::user()->hasRole('super_admin');

        $baseQuery = User::query();
        if (! $isSuperAdmin) {
            $baseQuery->whereDoesntHave('roles', function ($q) {
                $q->where('name', 'super_admin');
            });
        }

        $hasActiveCol = \Illuminate\Support\Facades\Schema::hasColumn('users', 'is_active');

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'active' => $hasActiveCol ? (clone $baseQuery)->where('is_active', true)->count() : (clone $baseQuery)->count(),
            'inactive' => $hasActiveCol ? (clone $baseQuery)->where('is_active', false)->count() : 0,
            'unverified' => (clone $baseQuery)->whereNull('email_verified_at')->count(),
        ];

        $sortField = in_array($this->sortField, self::ALLOWED_SORT_FIELDS, true) ? $this->sortField : 'name';
        if ($sortField === 'is_active' && ! $hasActiveCol) {
            $sortField = 'name';
        }

        $query = (clone $baseQuery)->with('roles')
            ->when($this->search, function ($q) {
                $search = trim($this->search);
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('cnic', 'like', "%{$search}%");
                });
            })
            ->when($this->roleFilter, function ($q) {
                $q->whereHas('roles', fn($r) => $r->where('name', $this->roleFilter));
            })
            ->when($hasActiveCol && $this->statusFilter === 'active', fn($q) => $q->where('is_active', true))
            ->when($hasActiveCol && $this->statusFilter === 'inactive', fn($q) => $q->where('is_active', false))
            ->when($this->statusFilter === 'unverified', fn($q) => $q->whereNull('email_verified_at'));

        $users = $query->orderBy($sortField, $this->sortDirection)
            ->paginate(10);

        $roles = Role::query()
            ->when(! $isSuperAdmin, fn($q) => $q->where('name', '!=', 'super_admin'))
            ->orderBy('name')
            ->pluck('name');

        return view('livewire.users.users-table', compact('users', 'roles', 'stats', 'isSuperAdmin'));
    }
}
