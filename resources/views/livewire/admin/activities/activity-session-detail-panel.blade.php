<div>
    <flux:modal name="activity-session-detail-panel" variant="flyout" class="max-w-xl w-full" x-on:hidden="$wire.closePanel()">
        <div wire:key="activity-session-detail-content">
            @include('livewire.admin.activities.partials.activity-session-detail-content')
        </div>
    </flux:modal>
</div>
