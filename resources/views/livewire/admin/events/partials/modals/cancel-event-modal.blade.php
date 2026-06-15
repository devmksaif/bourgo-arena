<flux:modal name="cancel-event-modal" class="min-w-[22rem]">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Cancel Event') }}</flux:heading>
            <flux:subheading>{{ __('Are you sure you want to cancel this event? This action will mark all participants as canceled and flag payments for reconciliation.') }}</flux:subheading>
        </div>
        <div class="flex gap-2">
            <flux:spacer />
            <flux:modal.close>
                <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
            </flux:modal.close>
            <flux:button wire:click="confirmCancel" variant="danger">{{ __('Confirm Cancellation') }}</flux:button>
        </div>
    </div>
</flux:modal>
