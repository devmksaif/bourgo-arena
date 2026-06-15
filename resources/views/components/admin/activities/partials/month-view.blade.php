<div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900/40">
    <div class="grid grid-cols-7 border-b border-zinc-200 bg-zinc-50/80 dark:border-zinc-700/50 dark:bg-zinc-800/40">
        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dayLabel)
            <div class="px-3 py-3 text-center text-xs font-bold uppercase tracking-widest text-zinc-500 dark:text-zinc-400">
                {{ __($dayLabel) }}
            </div>
        @endforeach
    </div>

    @foreach ($this->weeks as $week)
        <div class="grid grid-cols-7 divide-x divide-zinc-100 border-b border-zinc-100 dark:divide-zinc-800 dark:border-zinc-800 last:border-b-0">
            @foreach ($week as $date)
                @php
                    $isCurrentMonth = $date->month === $this->monthStart->month;
                    $isToday = $date->isToday();
                    $daySessions = $isCurrentMonth ? $this->monthSessionsForDay($date) : collect();
                    $dayIndex = $date->dayOfWeekIso - 1;
                @endphp

                <div wire:key="month-day-{{ $date->format('Y-m-d') }}"
                    class="group relative min-h-[120px] p-2 transition-colors {{ $isCurrentMonth ? 'bg-white dark:bg-zinc-900/30' : 'bg-zinc-50/50 dark:bg-zinc-800/20' }} {{ $isToday ? 'ring-1 ring-inset ring-blue-500/30' : '' }}"
                >
                    <div class="flex items-start justify-between">
                        <button
                            type="button"
                            wire:click="openCreateForDate('{{ $date->toDateString() }}')"
                            class="flex size-7 items-center justify-center rounded-full text-xs font-bold transition-all
                                {{ $isToday ? 'bg-blue-600 text-white shadow-sm' : ($isCurrentMonth ? 'text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-700' : 'text-zinc-400 dark:text-zinc-600') }}"
                        >
                            {{ $date->format('j') }}
                        </button>

                        <div class="flex items-center gap-1">
                            @if ($isCurrentMonth && $daySessions->isNotEmpty())
                                <span class="rounded-full bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                                    {{ $daySessions->count() }}
                                </span>
                            @endif

                            @if ($isCurrentMonth)
                                <button
                                    type="button"
                                    wire:click="openCreateForDate('{{ $date->toDateString() }}')"
                                    class="flex size-5 items-center justify-center rounded-full text-[11px] font-bold leading-none text-zinc-400 opacity-0 transition-all hover:bg-blue-500 hover:text-white hover:opacity-100 group-hover:opacity-60 dark:text-zinc-500 dark:hover:text-white"
                                    title="{{ __('Add session') }}"
                                >+</button>
                            @endif
                        </div>
                    </div>

                    @if ($isCurrentMonth && $daySessions->isNotEmpty())
                        <div class="mt-2 space-y-1.5">
                            @foreach ($daySessions->take(4) as $session)
                                @php
                                    $status = $this->getSessionStatus($session, $date);
                                    $reservationsCount = $this->getReservationsCount($session->id, $date);
                                    $isReserved = $reservationsCount > 0;
                                @endphp
                                @include('components.admin.activities.partials.session-pill')
                            @endforeach

                            @if ($daySessions->count() > 4)
                                <button
                                    type="button"
                                    wire:click="openCreateForDate('{{ $date->toDateString() }}')"
                                    class="w-full rounded-md px-2 py-0.5 text-center text-[11px] font-medium text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200 transition-colors"
                                >
                                    +{{ $daySessions->count() - 4 }} {{ __('more') }}
                                </button>
                            @endif
                        </div>
                    @elseif ($isCurrentMonth)
                        <div class="mt-2 flex flex-1 items-center justify-center min-h-[60px]">
                            <button
                                type="button"
                                wire:click="openCreateForDate('{{ $date->toDateString() }}')"
                                class="flex items-center gap-1 rounded-lg px-3 py-2 text-[11px] font-medium text-zinc-400 opacity-0 transition-all hover:bg-blue-50 hover:text-blue-600 group-hover:opacity-100 dark:text-zinc-500 dark:hover:bg-blue-950/30 dark:hover:text-blue-400"
                            >
                                <flux:icon name="plus" variant="mini" class="size-3" />
                                <span>{{ __('Add session') }}</span>
                            </button>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach
</div>
