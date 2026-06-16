<x-ui.dashboard.page-wrapper>
    <x-ui.dashboard.page-header
        :title="__('Activities & Courts')"
        :subtitle="__('Create courts like Padel 1 and Padel 2, then manage their availability slots.')"
    >
        <x-slot name="actions">
            <flux:button wire:click="openCreateFlyout" variant="primary" icon="plus">{{ __('New Activity') }}</flux:button>
        </x-slot>
    </x-ui.dashboard.page-header>

    <x-ui.filter-row>
        <x-slot name="search">
            <flux:input
                wire:model.live.debounce.300ms="search"
                type="search"
                :label="__('Search')"
                :placeholder="__('Title or description')"
                icon="magnifying-glass"
            />
        </x-slot>

        <x-slot name="controls">
            {{-- Service Filter --}}
            <div class="w-56" style="min-width:160px">
                <flux:field>
                    <flux:label>{{ __('Service') }}</flux:label>
                    <flux:select wire:model.live="serviceFilter" placeholder="{{ __('All Services') }}">
                        <flux:select.option value="">{{ __('All Services') }}</flux:select.option>
                        @foreach($this->availableServices as $service)
                            <flux:select.option value="{{ $service->id }}">{{ $service->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </flux:field>
            </div>

            {{-- Status Filter --}}
            <div class="w-56" style="min-width:160px">
                <flux:field>
                    <flux:label>{{ __('Status') }}</flux:label>
                    <flux:select wire:model.live="statusFilter" placeholder="{{ __('All Statuses') }}">
                        <flux:select.option value="">{{ __('All Statuses') }}</flux:select.option>
                        <flux:select.option value="active">{{ __('Active') }}</flux:select.option>
                        <flux:select.option value="inactive">{{ __('Inactive') }}</flux:select.option>
                    </flux:select>
                </flux:field>
            </div>

        </x-slot>
    </x-ui.filter-row>

    <x-ui.dashboard.table-shell borderless loading-targets="search,serviceFilter,statusFilter" :has-rows="$this->activities->count() > 0">
        <x-slot name="loading">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                @for ($i = 0; $i < 6; $i++)
                    <div class="rounded-2xl bg-white dark:bg-zinc-800">
                        <flux:skeleton class="h-32 w-full rounded-t-2xl" />
                        <div class="p-4">
                            <flux:skeleton class="h-4 w-3/4 mb-2" />
                            <flux:skeleton class="h-3 w-1/2 mb-4" />
                            <div class="flex justify-between items-center">
                                <flux:skeleton class="h-6 w-20 rounded-lg" />
                                <flux:skeleton class="h-8 w-24 rounded-lg" />
                            </div>
                        </div>
                    </div>
                @endfor
            </div>
        </x-slot>

        <x-slot name="empty">
            <x-ui.dashboard.empty-state
                table
                icon="plus-circle"
                :title="__('No activities found')"
                :subtitle="__('All your activities will appear here. Get started by creating your first activity.')"
                :button-label="__('New Activity')"
                button-wire-click="openCreateFlyout"
            />
        </x-slot>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->activities as $activity)
                <div wire:key="activity-card-{{ $activity->id }}" class="group relative flex flex-col rounded-2xl bg-white p-5 shadow-sm transition-all hover:shadow-md dark:bg-zinc-900/40">
                    {{-- Header with Carousel --}}
                    @php
                        $carouselImages = collect($activity->images ?? [])
                            ->whenEmpty(fn($c) => $activity->image_url ? collect([$activity->image_url]) : $c)
                            ->values()
                            ->map(fn($p) => Str::startsWith($p, ['http', '/storage']) ? $p : asset('storage/'.$p))
                            ->toArray();
                    @endphp
                    <div class="relative overflow-hidden rounded-xl mb-4 group/carousel" x-data="{ 
                        active: 0, 
                        images: {{ json_encode($carouselImages) }},
                        next() { if(this.images.length) this.active = (this.active + 1) % this.images.length },
                        prev() { if(this.images.length) this.active = (this.active - 1 + this.images.length) % this.images.length },
                        init() { if(this.images.length > 1) setInterval(() => this.next(), 5000) }
                    }">
                        @if(!empty($carouselImages))
                            <div class="relative aspect-video w-full overflow-hidden bg-zinc-100 dark:bg-zinc-800">
                                <template x-for="(img, idx) in images" :key="'act-card-'+idx">
                                    <div 
                                        x-show="active === idx" 
                                        x-transition:enter="transition ease-out duration-700"
                                        x-transition:enter-start="opacity-0 scale-105"
                                        x-transition:enter-end="opacity-100 scale-100"
                                        x-transition:leave="transition ease-in duration-500"
                                        x-transition:leave-start="opacity-100"
                                        x-transition:leave-end="opacity-0"
                                        class="absolute inset-0 h-full w-full"
                                    >
                                        <img :src="img" class="h-full w-full object-cover" loading="lazy"
                                             x-on:error="$el.remove()"
                                        >
                                    </div>
                                </template>

                                @if(count($carouselImages) > 1)
                                    <div class="absolute inset-0 flex items-center justify-between px-3 opacity-0 group-hover/carousel:opacity-100 transition-opacity duration-300 pointer-events-none">
                                        <button @click.stop="prev" class="pointer-events-auto flex size-8 items-center justify-center rounded-full bg-black/20 text-white shadow-sm ring-1 ring-white/10 hover:bg-black/40 transition-all backdrop-blur-md dark:bg-white/10 dark:hover:bg-white/20">
                                            <flux:icon name="chevron-left" variant="mini" class="size-4" />
                                        </button>
                                        <button @click.stop="next" class="pointer-events-auto flex size-8 items-center justify-center rounded-full bg-black/20 text-white shadow-sm ring-1 ring-white/10 hover:bg-black/40 transition-all backdrop-blur-md dark:bg-white/10 dark:hover:bg-white/20">
                                            <flux:icon name="chevron-right" variant="mini" class="size-4" />
                                        </button>
                                    </div>
                                    
                                    <div class="absolute bottom-3 left-1/2 flex -translate-x-1/2 gap-1.5 p-1 rounded-full bg-black/20 backdrop-blur-xs">
                                        <template x-for="(img, idx) in images" :key="'act-dot-'+idx">
                                            <button 
                                                @click.stop="active = idx"
                                                :class="active === idx ? 'bg-white w-4' : 'bg-white/40 w-1.5 hover:bg-white/60'" 
                                                class="h-1.5 rounded-full transition-all duration-300"
                                            ></button>
                                        </template>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="flex aspect-video w-full items-center justify-center bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400">
                                <flux:icon name="building-storefront" class="size-12 opacity-20" />
                            </div>
                        @endif

                        {{-- Activity Info Overlay --}}
                        <div class="absolute bottom-0 left-0 right-0 bg-linear-to-t from-black/60 to-transparent p-4 text-white">
                            <h3 class="truncate font-semibold">{{ $activity->title }}</h3>
                            <div class="mt-1 flex items-center gap-2">
                                @if($activity->service)
                                    <span class="text-xs font-medium text-blue-200">{{ $activity->service->name }}</span>
                                @endif
                            </div>
                        </div>
                        
                        <div class="absolute top-2 right-2">
                            <flux:dropdown wire:key="activity-dropdown-{{ $activity->id }}" position="bottom" align="end">
                                <flux:button
                                    variant="ghost"
                                    size="sm"
                                    icon="ellipsis-horizontal"
                                    class="!px-2 text-white hover:bg-white/20"
                                />
                                <flux:menu>
                                    <flux:menu.item icon="eye" wire:click="openDetailFlyout({{ $activity->id }})">
                                        {{ __('View Court') }}
                                    </flux:menu.item>
                                    <flux:menu.item icon="calendar-days" :href="route('admin.activities.sessions', $activity)" wire:navigate>
                                        {{ __('Manage Sessions') }}
                                    </flux:menu.item>
                                    <flux:menu.item icon="pencil-square" wire:click="openEditFlyout({{ $activity->id }})">
                                        {{ __('Edit Activity') }}
                                    </flux:menu.item>
                                </flux:menu>
                            </flux:dropdown>
                        </div>
                    </div>

                    {{-- Info Grid --}}
                    <div class="grid grid-cols-2 gap-4 py-3 border-b border-zinc-100 dark:border-zinc-800">
                        <div class="flex items-center gap-2">
                            <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                <flux:icon name="currency-dollar" variant="mini" class="size-4" />
                            </div>
                            <div class="min-w-0">
                                <div class="text-[10px] font-medium uppercase tracking-wider text-zinc-500">{{ __('Price') }}</div>
                                <div class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ number_format((float) $activity->base_price, 2) }} {{ $activity->currency }}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                <flux:icon name="calendar-days" variant="mini" class="size-4" />
                            </div>
                            <div class="min-w-0">
                                <div class="text-[10px] font-medium uppercase tracking-wider text-zinc-500">{{ __('Sessions') }}</div>
                                <div class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $activity->sessions_count }}</div>
                            </div>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="mt-auto pt-5 flex items-center justify-between">
                        <x-ui.dashboard.status-badge
                            :status="$activity->is_active ? 'active' : 'inactive'"
                            :label="$activity->is_active ? __('Active') : __('Inactive')"
                            :color="$activity->is_active ? 'green' : 'red'"
                        />

                        <flux:button variant="ghost" size="sm" wire:click="openDetailFlyout({{ $activity->id }})">
                            {{ __('Details') }}
                        </flux:button>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($this->activities->hasPages())
            <x-slot name="pagination">
                {{ $this->activities->links() }}
            </x-slot>
        @endif
    </x-ui.dashboard.table-shell>

    @include('livewire.admin.activities.partials.create-edit-flyout')

    @include('livewire.admin.activities.partials.detail-flyout')

    @include('livewire.admin.shared.partials.confirm-image-delete-modal')
</x-ui.dashboard.page-wrapper>
