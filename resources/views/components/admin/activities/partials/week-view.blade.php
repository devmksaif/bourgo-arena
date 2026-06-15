<div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900/40">
    <div class="grid grid-cols-7 border-b border-zinc-200 bg-zinc-50/80 dark:border-zinc-700/50 dark:bg-zinc-800/40">
        @foreach ($this->days as $date)
            @php
                $dayIndex = $date->dayOfWeekIso - 1;
                $daySessions = $this->sessionsForDay($dayIndex);
            @endphp
            <div class="group flex flex-col items-center gap-1 px-2 py-3 {{ $date->isToday() ? 'bg-blue-50/50 dark:bg-blue-950/20' : '' }}">
                <span class="text-[10px] font-bold uppercase tracking-widest {{ $date->isToday() ? 'text-blue-600 dark:text-blue-400' : 'text-zinc-400 dark:text-zinc-500' }}">
                    {{ $date->translatedFormat('D') }}
                </span>
                <span class="text-lg font-black leading-none {{ $date->isToday() ? 'text-blue-600 dark:text-blue-400' : 'text-zinc-900 dark:text-zinc-100' }}">
                    {{ $date->format('j') }}
                </span>
                <div class="flex items-center gap-1 mt-0.5">
                    @if ($daySessions->isNotEmpty())
                        <span class="rounded-full bg-zinc-200/70 px-1.5 py-px text-[10px] font-bold text-zinc-500 dark:bg-zinc-700/70 dark:text-zinc-400">
                            {{ $daySessions->count() }}
                        </span>
                    @endif
                    <button
                        type="button"
                        wire:click="openCreateModal({{ $dayIndex }})"
                        class="flex size-5 items-center justify-center rounded-full text-[11px] font-bold leading-none text-zinc-400 opacity-0 transition-all hover:bg-blue-500 hover:text-white hover:opacity-100 group-hover:opacity-60 dark:text-zinc-500 dark:hover:text-white"
                        title="{{ __('Add session') }}"
                    >+</button>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-7 divide-x divide-zinc-100 dark:divide-zinc-800">
        @foreach ($this->days as $date)
            @php
                $dayIndex = $date->dayOfWeekIso - 1;
                $daySessions = $this->sessionsForDay($dayIndex);
            @endphp
            <div wire:key="week-day-col-{{ $dayIndex }}"
                class="group relative min-h-[160px] p-2 {{ $date->isToday() ? 'bg-blue-50/20 dark:bg-blue-950/10' : '' }}">
                @if ($daySessions->isNotEmpty())
                    <div class="space-y-1.5">
                        @foreach ($daySessions as $session)
                            @php
                                $status = $this->getSessionStatus($session, $date);
                                $reservationsCount = $this->getReservationsCount($session->id, $date);
                                $isReserved = $reservationsCount > 0;
                            @endphp
                            @include('components.admin.activities.partials.session-pill')
                        @endforeach
                    </div>
                @else
                    <div class="flex h-full min-h-[120px] flex-col items-center justify-center gap-2 opacity-0 transition-opacity group-hover:opacity-100">
                        <button
                            type="button"
                            wire:click="openCreateModal({{ $dayIndex }})"
                            class="flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-[11px] font-medium text-zinc-400 hover:bg-blue-50 hover:text-blue-600 dark:text-zinc-500 dark:hover:bg-blue-950/30 dark:hover:text-blue-400"
                        >
                            <flux:icon name="plus" variant="mini" class="size-3" />
                            <span>{{ __('Add session') }}</span>
                        </button>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
