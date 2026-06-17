<x-ui.dashboard.page-wrapper>
    {{-- Event Participants Management --}}
    <x-ui.dashboard.page-header
        :title="__('Participants: :name', ['name' => $event->name])"
        :subtitle="__('Manage all participants and teams registered for this championship.')"
    >
        <x-slot name="actions">
            <flux:button href="{{ route('admin.events.index') }}" icon="arrow-left" variant="ghost">{{ __('Back to Events') }}</flux:button>
            <flux:button wire:click="openAddParticipantModal" variant="primary" icon="plus">{{ __('Add Participant') }}</flux:button>
        </x-slot>
    </x-ui.dashboard.page-header>

    <x-ui.filter-row>
        <x-slot name="search">
            <flux:input
                wire:model.live.debounce.300ms="search"
                type="search"
                :label="__('Search')"
                :placeholder="__('Search by name or email...')"
                icon="magnifying-glass"
            />
        </x-slot>

        <x-slot name="controls">
            <div class="w-48" style="min-width:140px">
                <flux:field>
                    <flux:label>{{ __('Status') }}</flux:label>
                    <flux:select wire:model.live="statusFilter" placeholder="{{ __('All Statuses') }}">
                        <flux:select.option value="">{{ __('All Statuses') }}</flux:select.option>
                        <flux:select.option value="registered">{{ __('Registered') }}</flux:select.option>
                        <flux:select.option value="checked_in">{{ __('Checked In') }}</flux:select.option>
                        <flux:select.option value="canceled">{{ __('Canceled') }}</flux:select.option>
                    </flux:select>
                </flux:field>
            </div>

            <div class="w-48" style="min-width:140px">
                <flux:field>
                    <flux:label>{{ __('Team') }}</flux:label>
                    <flux:select wire:model.live="teamFilter" placeholder="{{ __('All Teams') }}">
                        <flux:select.option value="">{{ __('All Teams') }}</flux:select.option>
                        @foreach($this->availableTeams as $team)
                            <flux:select.option value="{{ $team->id }}">{{ $team->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </flux:field>
            </div>
        </x-slot>
    </x-ui.filter-row>

    <x-ui.dashboard.table-shell borderless loading-targets="search,statusFilter,teamFilter" :has-rows="$participants->count() > 0">
        <x-slot name="loading">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @for ($i = 0; $i < 8; $i++)
                    <div class="rounded-2xl bg-white p-4 dark:bg-zinc-800">
                        <div class="flex items-center gap-3">
                            <flux:skeleton class="size-10 rounded-full" />
                            <div class="space-y-2">
                                <flux:skeleton class="h-4 w-24" />
                                <flux:skeleton class="h-3 w-16" />
                            </div>
                        </div>
                        <div class="mt-4 flex gap-2">
                            <flux:skeleton class="h-6 w-16 rounded-lg" />
                            <flux:skeleton class="h-6 w-16 rounded-lg" />
                        </div>
                        <div class="mt-6 flex items-center justify-between">
                            <flux:skeleton class="h-8 w-20 rounded-lg" />
                            <flux:skeleton class="h-8 w-8 rounded-lg" />
                        </div>
                    </div>
                @endfor
            </div>
        </x-slot>

        <x-slot name="empty">
            <x-ui.dashboard.empty-state
                table
                icon="users"
                :title="__('No participants found')"
                :subtitle="__('Try adjusting your search or filters.')"
                :button-label="__('Add Participant')"
                button-wire-click="openAddParticipantModal"
            />
        </x-slot>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
            @foreach ($participants as $participant)
                <div wire:key="participant-card-{{ $participant->id }}" class="group relative flex flex-col rounded-2xl bg-white p-5 shadow-sm transition-all hover:shadow-md dark:bg-zinc-900/40">
                    {{-- Header --}}
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-ui.dashboard.member-avatar :member="$participant->user" size="sm" class="shrink-0" />
                            <div class="min-w-0 overflow-hidden">
                                <h3 class="truncate font-semibold text-zinc-900 dark:text-zinc-100">{{ $participant->user->name }}</h3>
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $participant->user->email }}</p>
                            </div>
                        </div>

                        <flux:dropdown wire:key="participant-dropdown-{{ $participant->id }}" position="bottom" align="end">
                            <flux:button
                                variant="ghost"
                                size="sm"
                                icon="ellipsis-horizontal"
                                class="!px-2 hover:bg-zinc-100 dark:hover:bg-zinc-800"
                                aria-label="{{ __('Open actions for :name', ['name' => $participant->user->name]) }}"
                            />
                            <flux:menu>
                                @if(!$participant->has_checked_in && $participant->status !== 'canceled')
                                    <flux:menu.item icon="check-circle" wire:click="checkIn({{ $participant->id }})">
                                        {{ __('Check In') }}
                                    </flux:menu.item>
                                    <flux:menu.separator />
                                @endif
                                <flux:menu.item icon="trash" variant="danger" wire:click="confirmRemoval({{ $participant->id }})">
                                    {{ __('Remove Participant') }}
                                </flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                    </div>

                    {{-- Info Row --}}
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if($participant->team)
                            <flux:badge size="sm" color="indigo" variant="subtle" icon="user-group">
                                {{ $participant->team->name }}
                            </flux:badge>
                        @endif

                        @if($participant->seed_number)
                            <flux:badge size="sm" color="amber" variant="subtle" icon="star">
                                {{ __('Seed') }}: {{ $participant->seed_number }}
                            </flux:badge>
                        @endif
                    </div>

                    {{-- Status / Footer --}}
                    <div class="mt-auto pt-6 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <x-ui.dashboard.status-badge
                                :status="$participant->status"
                                :label="__(ucfirst(str_replace('_', ' ', $participant->status)))"
                                :color="match($participant->status) {
                                    'registered' => 'blue',
                                    'checked_in' => 'green',
                                    'canceled' => 'red',
                                    default => 'zinc',
                                }"
                            />
                            
                            @if($participant->has_checked_in)
                                <flux:tooltip wire:key="participant-checked-in-tooltip-{{ $participant->id }}" content="{{ __('Checked In') }}">
                                    <flux:icon.check-badge class="size-4 text-green-500" />
                                </flux:tooltip>
                            @endif
                        </div>

                        <flux:button variant="ghost" size="sm" wire:click="openDetails({{ $participant->id }})">
                            {{ __('Details') }}
                        </flux:button>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($participants->hasPages())
            <x-slot name="pagination">
                {{ $participants->links() }}
            </x-slot>
        @endif
    </x-ui.dashboard.table-shell>

    @include('livewire.admin.events.partials.participant-detail-flyout')

    <flux:modal name="confirm-remove-participant-modal" class="max-w-md w-full" wire:model.self="showRemoveConfirmModal">
        <div>
            <flux:heading size="lg">{{ __('Remove Participant') }}</flux:heading>
            <flux:subheading class="mt-2">
                {{ __('Are you sure you want to remove :name from this event?', ['name' => $removingParticipant?->user?->name ?? __('this participant')]) }}
            </flux:subheading>
        </div>

        @if($removingParticipant)
            <div class="mt-4 rounded-xl bg-red-50 p-4 dark:bg-red-900/20">
                <div class="flex items-start gap-3">
                    <flux:icon.exclamation-triangle class="mt-0.5 size-5 shrink-0 text-red-600 dark:text-red-400" />
                    <div class="text-sm text-red-700 dark:text-red-300">
                        {{ __('This action cannot be undone. The participant will be permanently removed from the event.') }}
                    </div>
                </div>
            </div>
        @endif

        <div class="mt-6 flex justify-end gap-2">
            <flux:button variant="ghost" wire:click="closeRemoveConfirmModal">
                {{ __('Cancel') }}
            </flux:button>
            <flux:button variant="danger" type="button" wire:click="removeParticipant" wire:loading.attr="disabled">
                {{ __('Remove') }}
            </flux:button>
        </div>
    </flux:modal>

    <flux:modal name="add-participant-modal" class="max-w-lg w-full" wire:model="showAddModal" x-on:hidden="$wire.closeAddModal()">
        <form wire:submit.prevent="addParticipant" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Add Participant') }}</flux:heading>
                <flux:subheading>{{ __('Search for a member to add to this event.') }}</flux:subheading>
            </div>

            <div class="space-y-4">
                <flux:field>
                    <flux:label>{{ __('Search Member') }}</flux:label>
                    <flux:input
                        wire:model.live.debounce.300ms="memberSearch"
                        type="search"
                        :placeholder="__('Search by name, email or phone...')"
                        icon="magnifying-glass"
                    />
                </flux:field>

                @if($this->searchResults->isNotEmpty())
                    <div class="max-h-48 overflow-y-auto rounded-2xl border border-zinc-200 dark:border-zinc-700">
                        @foreach($this->searchResults as $member)
                            <button
                                type="button"
                                wire:click="selectMember({{ $member->id }})"
                                class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-zinc-50 dark:hover:bg-zinc-800/50 {{ $selectedMemberId === $member->id ? 'bg-zinc-50 dark:bg-zinc-800/50' : '' }}"
                            >
                                <x-ui.dashboard.member-avatar :member="$member" size="sm" class="shrink-0" />
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-zinc-900 dark:text-white">{{ $member->name }}</div>
                                    <div class="truncate text-xs text-zinc-500">{{ $member->email }}</div>
                                </div>
                            </button>
                        @endforeach
                    </div>
                @elseif($memberSearch !== '' && $selectedMemberId === null)
                    <p class="text-sm text-zinc-500">{{ __('No members found.') }}</p>
                @endif

                @if($selectedMemberId)
                    <flux:field>
                        <flux:label>{{ __('Team') }}</flux:label>
                        <flux:select wire:model="selectedTeamId" placeholder="{{ __('No Team') }}">
                            <flux:select.option value="">{{ __('No Team') }}</flux:select.option>
                            @foreach($this->availableTeams as $team)
                                <flux:select.option value="{{ $team->id }}">{{ $team->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </flux:field>
                @endif
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" :disabled="!$selectedMemberId">
                    {{ __('Add Participant') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</x-ui.dashboard.page-wrapper>

