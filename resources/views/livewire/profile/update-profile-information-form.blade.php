<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component
{
    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (! $user->hasRole(['super_admin', 'admin'])) {
            abort(403, 'Only administrators can update official name or email.');
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section>
    <form wire:submit="updateProfileInformation">
        @php $canEditProfile = Auth::user()->hasRole(['super_admin', 'admin']); @endphp
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <x-falcon.form-group label="Name" name="name" required="true" class="mb-0">
                    @if ($canEditProfile)
                        <input type="text" wire:model="name" id="name" class="form-control shadow-none" placeholder="Enter your name" autocomplete="name">
                    @else
                        <div class="input-group">
                            <input type="text" wire:model="name" id="name" class="form-control shadow-none bg-light text-muted" readonly title="Name is managed by the system administrator.">
                            <span class="input-group-text bg-light text-500" title="Read-only"><span class="fas fa-lock fs--2"></span></span>
                        </div>
                    @endif
                </x-falcon.form-group>
            </div>

            <div class="col-md-6">
                <x-falcon.form-group label="Email" name="email" required="true" helpText="Used as your login username." class="mb-0">
                    @if ($canEditProfile)
                        <input type="email" wire:model="email" id="email" class="form-control shadow-none" placeholder="Enter email address" autocomplete="email">
                    @else
                        <div class="input-group">
                            <input type="email" wire:model="email" id="email" class="form-control shadow-none bg-light text-muted" readonly title="Email is managed by the system administrator.">
                            <span class="input-group-text bg-light text-500" title="Read-only"><span class="fas fa-lock fs--2"></span></span>
                        </div>
                    @endif
                </x-falcon.form-group>
            </div>

            @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                <div class="col-12">
                    <div class="p-2 px-3 border border-warning rounded bg-warning-subtle d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span class="text-warning-emphasis fs--1">
                            <i class="fas fa-exclamation-triangle me-1"></i> Your email address is unverified.
                        </span>
                        <button wire:click.prevent="sendVerification" class="btn btn-link btn-sm p-0 fw-semi-bold">
                            Re-send verification email
                        </button>
                    </div>

                    @if (session('status') === 'verification-link-sent')
                        <div class="text-success fs--2 mt-1">
                            <i class="fas fa-check-circle me-1"></i> A new verification link has been sent to your email address.
                        </div>
                    @endif
                </div>
            @endif
        </div>

        @if (Auth::user()->hasRole(['super_admin', 'admin']))
            <div class="d-flex align-items-center gap-3">
                <x-falcon.button type="submit" variant="primary" icon="fas fa-save" loadingTarget="updateProfileInformation">
                    Save Changes
                </x-falcon.button>

                @if (session('status') === 'profile-updated')
                    <span class="text-success fs--1" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 2000)">
                        <i class="fas fa-check me-1"></i> Saved.
                    </span>
                @endif
                
                <div x-data="{ show: false }" x-on:profile-updated.window="show = true; setTimeout(() => show = false, 2000)">
                    <span class="text-success fs--1" x-show="show" style="display: none;">
                        <i class="fas fa-check me-1"></i> Saved successfully.
                    </span>
                </div>
            </div>
        @else
            <div class="alert alert-info py-2 px-3 mb-0 fs--1 d-flex align-items-center">
                <span class="fas fa-info-circle me-2"></span>
                <span>Official name and email are managed by the system administrator.</span>
            </div>
        @endif
    </form>
</section>
