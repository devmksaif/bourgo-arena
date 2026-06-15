<flux:modal wire:model="showServiceFlyout" variant="flyout" class="w-full max-w-xl" x-on:hidden="$wire.closeServiceFlyout()">
    <form wire:submit.prevent="save">
        <div class="p-6">
            <flux:heading size="lg">{{ $serviceId === null ? __('Create Service') : __('Edit Service') }}</flux:heading>
            <flux:text variant="subtle">{{ __('Define a category like Gym, Yoga, or Padel.') }}</flux:text>

            <div class="mt-6 space-y-6">
                <flux:field>
                    <flux:label>{{ __('Service Name') }}</flux:label>
                    <flux:input wire:model="name" placeholder="{{ __('Premium Gym') }}" required />
                    <div class="min-h-[20px]"><flux:error name="name" /></div>
                </flux:field>

                <x-admin.media-gallery wireKey="service-" :images="$images" :newImages="$newImages" mediaType="service" />

                <flux:field>
                    <flux:label>{{ __('Description') }}</flux:label>
                    <flux:textarea wire:model="description" rows="3" required />
                    <div class="min-h-[20px]"><flux:error name="description" /></div>
                </flux:field>
            </div>
        </div>

        <div class="flex justify-end gap-2 px-6 pb-6">
            <flux:button type="button" variant="ghost" wire:click="closeServiceFlyout">{{ __('Cancel') }}</flux:button>
            <flux:button type="submit" variant="primary">{{ __('Save Service') }}</flux:button>
        </div>
    </form>
</flux:modal>
