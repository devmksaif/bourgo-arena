<flux:modal wire:model="showDetailFlyout" variant="flyout" class="w-full max-w-2xl" x-on:hidden="$wire.closeDetailFlyout()">
    @if ($this->selectedActivity !== null)
        <div class="space-y-6">
            @php
                $carouselImages = collect($this->selectedActivity->images ?? [])
                    ->whenEmpty(fn($c) => $this->selectedActivity->image_url ? collect([$this->selectedActivity->image_url]) : $c)
                    ->values()
                    ->map(fn($p) => Str::startsWith($p, ['http', '/storage']) ? $p : asset('storage/'.$p))
                    ->toArray();
            @endphp
            <div class="relative -mx-6 -mt-6 overflow-hidden bg-zinc-900 aspect-video group/viewer"
                 x-data="{
                     active: 0,
                     images: {{ json_encode($carouselImages) }},
                     next() { if(this.images.length) this.active = (this.active + 1) % this.images.length },
                     prev() { if(this.images.length) this.active = (this.active - 1 + this.images.length) % this.images.length },
                     init() { if(this.images.length > 1) setInterval(() => this.next(), 5000) }
                 }">
                @if(!empty($carouselImages))
                    <template x-for="(img, idx) in images" :key="'act-view-'+idx">
                        <div x-show="active === idx"
                             x-transition:enter="transition ease-out duration-700"
                             x-transition:enter-start="opacity-0 scale-110"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-500"
                             x-transition:leave-start="opacity-100"
                             x-transition:leave-end="opacity-0"
                             class="absolute inset-0 h-full w-full">
                            <img :src="img" class="h-full w-full object-cover opacity-80" alt=""
                                 x-on:error="$el.remove()">
                        </div>
                    </template>

                    <div class="absolute inset-0 bg-linear-to-t from-zinc-900 via-zinc-900/20 to-transparent"></div>

                    @if(count($carouselImages) > 1)
                        <div class="absolute inset-0 flex items-center justify-between px-4 opacity-0 group-hover/viewer:opacity-100 transition-opacity duration-300 pointer-events-none">
                            <button @click.stop="prev" class="pointer-events-auto flex size-10 items-center justify-center rounded-full bg-white/10 text-white backdrop-blur-md hover:bg-white/20 transition-all border border-white/10">
                                <flux:icon name="chevron-left" class="size-5" />
                            </button>
                            <button @click.stop="next" class="pointer-events-auto flex size-10 items-center justify-center rounded-full bg-white/10 text-white backdrop-blur-md hover:bg-white/20 transition-all border border-white/10">
                                <flux:icon name="chevron-right" class="size-5" />
                            </button>
                        </div>
                        <div class="absolute bottom-6 left-1/2 flex -translate-x-1/2 gap-2 p-1.5 rounded-full bg-black/40 backdrop-blur-sm border border-white/10">
                            <template x-for="(img, idx) in images" :key="'act-view-dot-'+idx">
                                <button @click.stop="active = idx"
                                        :class="active === idx ? 'bg-white w-6' : 'bg-white/30 w-2 hover:bg-white/50'"
                                        class="h-2 rounded-full transition-all duration-300"></button>
                            </template>
                        </div>
                    @endif
                @else
                    <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-zinc-800 to-zinc-900">
                        <flux:icon name="building-storefront" class="size-20 text-white/10" />
                    </div>
                @endif

                <div class="absolute top-6 left-6">
                    <x-ui.dashboard.status-badge
                        :status="$this->selectedActivity->is_active ? 'active' : 'inactive'"
                        :label="$this->selectedActivity->is_active ? __('Active') : __('Inactive')"
                        :color="$this->selectedActivity->is_active ? 'green' : 'red'"
                        class="shadow-xl"
                    />
                </div>

                <div class="absolute bottom-12 left-6 right-6">
                    <h2 class="text-3xl font-black tracking-tight text-white drop-shadow-md">{{ $this->selectedActivity->title }}</h2>
                    <div class="mt-2 flex items-center gap-3">
                        @if($this->selectedActivity->service)
                            <span class="inline-flex items-center rounded-md bg-blue-500/20 px-2 py-1 text-xs font-bold text-blue-300 backdrop-blur-md ring-1 ring-inset ring-blue-500/30">
                                {{ $this->selectedActivity->service->name }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="flex flex-col p-4 rounded-2xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-100 dark:border-zinc-700/50">
                    <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400 mb-1">{{ __('Base Price') }}</span>
                    <span class="text-xl font-black text-zinc-900 dark:text-zinc-100">{{ number_format((float) $this->selectedActivity->base_price, 2) }} <span class="text-sm font-medium text-zinc-500">{{ $this->selectedActivity->currency }}</span></span>
                </div>
                <div class="flex flex-col p-4 rounded-2xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-100 dark:border-zinc-700/50">
                    <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400 mb-1">{{ __('Availability') }}</span>
                    <span class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $this->selectedActivity->sessions_count }} {{ __('Active Sessions') }}</span>
                    <span class="text-[10px] text-zinc-500 font-medium">{{ __('Real-time management') }}</span>
                </div>
            </div>

            @if($this->selectedActivity->description)
                <div class="space-y-3">
                    <h3 class="text-xs font-black uppercase tracking-widest text-zinc-400">{{ __('Description') }}</h3>
                    <div class="prose dark:prose-invert max-w-none text-zinc-600 dark:text-zinc-400 leading-relaxed text-sm">
                        {{ $this->selectedActivity->description }}
                    </div>
                </div>
            @endif

            @if(!empty($this->selectedActivity->features))
                <div class="space-y-3">
                    <h3 class="text-xs font-black uppercase tracking-widest text-zinc-400">{{ __('Features & Amenities') }}</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($this->selectedActivity->features as $feature)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white dark:bg-zinc-800 px-3 py-1 text-xs font-bold text-zinc-700 dark:text-zinc-300 ring-1 ring-inset ring-zinc-200 dark:ring-zinc-700 shadow-xs">
                                <flux:icon name="check-circle" variant="mini" class="size-3.5 text-blue-500" />
                                {{ $feature }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex justify-end gap-2 border-t border-zinc-200 pt-6 dark:border-zinc-700">
                <flux:button variant="ghost" wire:click="closeDetailFlyout" class="flex-1">{{ __('Close') }}</flux:button>
                <flux:button variant="primary" icon="calendar-days" :href="route('admin.activities.sessions', $this->selectedActivity)" wire:navigate class="flex-1">
                    {{ __('Manage Sessions') }}
                </flux:button>
            </div>
        </div>
    @endif
</flux:modal>
