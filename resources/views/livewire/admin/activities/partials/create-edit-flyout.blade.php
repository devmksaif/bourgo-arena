<flux:modal wire:model="showActivityFlyout" variant="flyout" class="w-full max-w-2xl" x-on:hidden="$wire.closeActivityFlyout()">
    <form wire:submit.prevent="save">
        <div class="p-6">
            <flux:heading size="lg">{{ $activityId === null ? __('Create Activity') : __('Edit Activity') }}</flux:heading>
            <flux:text variant="subtle">{{ __('Court details only. Manage availability sessions from the Sessions page.') }}</flux:text>

            <div class="mt-6 space-y-5">
                <flux:field>
                    <flux:label>{{ __('Activity Title') }}</flux:label>
                    <flux:input wire:model="title" placeholder="{{ __('Stade Padel 1') }}" required />
                    <div class="min-h-[20px]"><flux:error name="title" /></div>
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Parent Service') }}</flux:label>
                    @if($this->availableServices->isNotEmpty())
                        <flux:select wire:model.live="serviceId" searchable placeholder="{{ __('Select a service...') }}" required>
                            <flux:select.option value="" disabled>{{ __('Select a service...') }}</flux:select.option>
                            @foreach($this->availableServices as $service)
                                <flux:select.option value="{{ $service->id }}">{{ $service->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    @else
                        <div class="p-4 rounded-lg border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800">
                            <flux:text variant="subtle">{{ __('No services available. Please create a service first.') }}</flux:text>
                        </div>
                    @endif
                    <div class="min-h-[20px]"><flux:error name="serviceId" /></div>
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Base Price') }}</flux:label>
                    <flux:input wire:model="basePrice" type="text" inputmode="decimal" placeholder="{{ __('50.000') }}" required :suffix="__('TND')" />
                    <div class="min-h-[20px]"><flux:error name="basePrice" /></div>
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Max Capacity') }}</flux:label>
                    <flux:input wire:model="capacity" type="number" min="1" placeholder="{{ __('e.g. 10') }}" required />
                    <flux:description>{{ __('Informational maximum number of participants.') }}</flux:description>
                    <div class="min-h-[20px]"><flux:error name="capacity" /></div>
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Description') }}</flux:label>
                    <flux:textarea wire:model="description" rows="4" required />
                    <div class="min-h-[20px]"><flux:error name="description" /></div>
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Features') }}</flux:label>
                    <flux:textarea wire:model="featuresInput" rows="3" :placeholder="__('Covered court, lights, locker room')" required />
                </flux:field>

                <x-admin.media-gallery wireKey="activity-" :images="$images" :newImages="$newImages" mediaType="activity" />

                <flux:switch wire:model="isActive" :label="$isActive ? __('Active') : __('Inactive')" />
            </div>
        </div>

        <div class="flex justify-end gap-2 px-6 pb-6">
            <flux:button type="button" variant="ghost" wire:click="closeActivityFlyout">{{ __('Cancel') }}</flux:button>
            <flux:button type="submit" variant="primary">{{ __('Save Activity') }}</flux:button>
        </div>
    </form>
</flux:modal>
