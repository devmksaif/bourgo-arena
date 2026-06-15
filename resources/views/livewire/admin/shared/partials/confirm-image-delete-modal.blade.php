<flux:modal name="confirm-image-delete" class="min-w-[22rem]">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Remove Image') }}</flux:heading>
            <flux:subheading>{{ __('Are you sure you want to remove this image from the gallery? This action will take effect only after you save the form.') }}</flux:subheading>
        </div>
        <div class="flex gap-2">
            <flux:spacer />
            <flux:button variant="ghost" wire:click="closeImageDeleteModal">{{ __('Cancel') }}</flux:button>
            <flux:button wire:click="executeImageDeletion" variant="danger">{{ __('Remove Image') }}</flux:button>
        </div>
    </div>
</flux:modal>
