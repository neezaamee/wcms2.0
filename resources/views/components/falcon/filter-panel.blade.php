@props([
    'livewire' => false,
])

<div {{ $attributes->merge(['class' => 'p-3 border-bottom bg-light']) }}>
    <div class="row justify-content-between align-items-center g-2">
        {{ $slot }}
        @if($livewire)
            <div class="col-auto">
                <span wire:loading.delay class="badge badge-soft-primary fs--2">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Loading...
                </span>
            </div>
        @endif
    </div>
</div>
