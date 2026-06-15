<!-- Modal -->
<flux:modal name="course-form-modal" variant="flyout" class="max-w-2xl w-full" x-on:hidden="$wire.resetForm()">
    <form wire:submit.prevent="save">
        <div class="p-6">
            <flux:heading size="lg">{{ $editingCourseId === null ? __('Create Course') : __('Edit Course') }}</flux:heading>
            <flux:text variant="subtle">{{ __('Design the master template for your course offerings.') }}</flux:text>

            <div class="mt-6 space-y-6">
                <flux:field>
                    <flux:label>{{ __('Course Name') }}</flux:label>
                    <flux:input wire:model="name" placeholder="{{ __('Advanced Yoga') }}" required />
                    <div class="min-h-[20px]"><flux:error name="name" /></div>
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Parent Service') }}</flux:label>
                    <flux:select wire:model.live="serviceId" searchable placeholder="{{ __('Select a service...') }}" required>
                        @foreach($this->availableServices as $service)
                            <flux:select.option value="{{ $service->id }}">{{ $service->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <div class="min-h-[20px]"><flux:error name="serviceId" /></div>
                </flux:field>

                <x-admin.media-gallery wireKey="course-" :images="$images" :newImages="$newImages" mediaType="course" />

                <flux:field>
                    <flux:label>{{ __('Description') }}</flux:label>
                    <flux:textarea wire:model="description" rows="3" required />
                    <div class="min-h-[20px]"><flux:error name="description" /></div>
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Status') }}</flux:label>
                    <flux:select wire:model="status">
                        <flux:select.option value="active">{{ __('Active') }}</flux:select.option>
                        <flux:select.option value="inactive">{{ __('Inactive') }}</flux:select.option>
                        <flux:select.option value="archived">{{ __('Archived') }}</flux:select.option>
                    </flux:select>
                    <div class="min-h-[20px]"><flux:error name="status" /></div>
                </flux:field>
            </div>
        </div>

        <div class="flex justify-end gap-2 px-6 pb-6">
            <flux:button type="button" variant="ghost" wire:click="closeModal">{{ __('Cancel') }}</flux:button>
            <flux:button type="submit" variant="primary">{{ __('Save Course') }}</flux:button>
        </div>
    </form>
</flux:modal>

@include('livewire.admin.shared.partials.confirm-image-delete-modal')
