<flux:modal name="delete-event-modal" class="min-w-[22rem]">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Delete Event') }}</flux:heading>
            <flux:subheading>{{ __('Are you sure you want to delete this event? This action is destructive and requires confirmation.') }}</flux:subheading>
        </div>

        <flux:field>
            <flux:label>{{ __('Please type the event name to confirm') }}</flux:label>
            <flux:input wire:model="deleteConfirmName" placeholder="{{ $eventToDelete?->name }}" required />
        </flux:field>

        <div class="flex gap-2">
            <flux:spacer />
            <flux:modal.close>
                <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
            </flux:modal.close>
            <flux:button wire:click="confirmDelete" variant="danger">{{ __('Delete Permanently') }}</flux:button>
        </div>
    </div>
</flux:modal>
