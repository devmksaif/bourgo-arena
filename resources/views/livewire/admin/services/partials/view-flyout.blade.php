<flux:modal wire:model="showViewFlyout" variant="flyout" class="w-full max-w-2xl">
    @if ($viewingService)
        <div class="space-y-6">
            @php
                $carouselImages = collect($viewingService->images ?? [])
                    ->whenEmpty(fn($c) => $viewingService->image_url ? collect([$viewingService->image_url]) : $c)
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
                    <template x-for="(img, idx) in images" :key="'view-'+idx">
                        <div x-show="active === idx"
                             x-transition:enter="transition ease-out duration-700"
                             x-transition:enter-start="opacity-0 scale-110"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-500"
                             x-transition:leave-start="opacity-100"
                             x-transition:leave-end="opacity-0"
                             class="absolute inset-0 h-full w-full">
                            <img :src="img" x-on:error="$el.remove()" class="h-full w-full object-cover opacity-80" alt="">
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
                            <template x-for="(img, idx) in images" :key="'view-dot-'+idx">
                                <button @click.stop="active = idx"
                                        :class="active === idx ? 'bg-white w-6' : 'bg-white/30 w-2 hover:bg-white/50'"
                                        class="h-2 rounded-full transition-all duration-300"></button>
                            </template>
                        </div>
                    @endif
                @else
                    <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-rose-500 to-rose-700 opacity-20">
                        <flux:icon name="building-storefront" class="size-20 text-white" />
                    </div>
                @endif

                <div class="absolute top-6 left-6">
                    <x-ui.dashboard.status-badge
                        :status="$viewingService->status"
                        :label="__(ucfirst($viewingService->status))"
                        :color="match($viewingService->status) {
                            'active' => 'green',
                            'inactive' => 'gray',
                            'archived' => 'orange',
                            default => 'zinc',
                        }"
                        class="shadow-xl"
                    />
                </div>

                <div class="absolute bottom-12 left-6 right-6">
                    <h2 class="text-3xl font-black tracking-tight text-white drop-shadow-md">{{ $viewingService->name }}</h2>
                    <div class="mt-2 flex items-center gap-3">
                        <span class="text-zinc-400 font-bold text-xs uppercase tracking-widest">{{ __('Service Category') }}</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="flex flex-col p-4 rounded-2xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-100 dark:border-zinc-700/50">
                    <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400 mb-1">{{ __('Plans') }}</span>
                    <span class="text-xl font-black text-zinc-900 dark:text-zinc-100">{{ $viewingService->plans_count }}</span>
                </div>
                <div class="flex flex-col p-4 rounded-2xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-100 dark:border-zinc-700/50">
                    <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400 mb-1">{{ __('Courses') }}</span>
                    <span class="text-xl font-black text-zinc-900 dark:text-zinc-100">{{ $viewingService->courses_count }}</span>
                </div>
                <div class="flex flex-col p-4 rounded-2xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-100 dark:border-zinc-700/50">
                    <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400 mb-1">{{ __('Events') }}</span>
                    <span class="text-xl font-black text-zinc-900 dark:text-zinc-100">{{ $viewingService->events_count }}</span>
                </div>
                <div class="flex flex-col p-4 rounded-2xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-100 dark:border-zinc-700/50">
                    <span class="text-[10px] font-black uppercase tracking-widest text-zinc-400 mb-1">{{ __('Activities') }}</span>
                    <span class="text-xl font-black text-zinc-900 dark:text-zinc-100">{{ $viewingService->activities_count }}</span>
                </div>
            </div>

            @if($viewingService->description)
                <div class="space-y-3">
                    <h3 class="text-xs font-black uppercase tracking-widest text-zinc-400">{{ __('About this service') }}</h3>
                    <div class="prose dark:prose-invert max-w-none text-zinc-600 dark:text-zinc-400 leading-relaxed text-sm">
                        {{ $viewingService->description }}
                    </div>
                </div>
            @endif

            <div class="flex justify-between gap-2 pt-6 border-t border-zinc-100 dark:border-zinc-800/50">
                <flux:button variant="ghost" wire:click="openEditFlyout({{ $viewingService->id }})" class="flex-1">{{ __('Edit Service') }}</flux:button>
                <flux:modal.close>
                    <flux:button variant="filled" class="flex-1">{{ __('Close') }}</flux:button>
                </flux:modal.close>
            </div>
        </div>
    @endif
</flux:modal>
