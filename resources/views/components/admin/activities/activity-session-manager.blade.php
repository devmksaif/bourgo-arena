<div class="space-y-8">
    <section class="overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900/40">
        <div class="grid gap-8 bg-zinc-50 p-6 text-zinc-900 dark:bg-gradient-to-br dark:from-zinc-950 dark:via-zinc-900 dark:to-zinc-800 sm:p-8 dark:text-white xl:grid-cols-[minmax(0,1.5fr),minmax(18rem,1fr)]">
            <div class="space-y-6">
                <div class="flex items-center gap-3 flex-wrap">
                    <a href="{{ route('admin.activities.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-medium text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200 transition-colors">
                        <flux:icon name="arrow-left" variant="mini" class="size-4" />
                        {{ __('Back to Activities') }}
                    </a>
                    <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                    <span class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ $activity->title }}</span>
                </div>

                <div class="inline-flex items-center gap-2 rounded-full border border-zinc-200 bg-zinc-100 px-3 py-1 text-xs font-medium uppercase tracking-[0.25em] text-zinc-500 dark:border-white/10 dark:bg-white/5 dark:text-white/70">
                    <span class="size-2 rounded-full bg-blue-400"></span>
                    {{ __('Activity Sessions') }}
                </div>

                <div class="space-y-3">
                    <flux:heading size="xl" level="1" class="text-zinc-900 dark:text-white">{{ $viewMode === 'month' ? __('Monthly Activity Schedule') : __('Weekly Activity Schedule') }}</flux:heading>
                    <p class="max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-300 sm:text-base">
                        {{ __('Plan recurring sessions for :activity, inspect the :mode at a glance, and jump into session details or creation without losing context.', ['activity' => $activity->title, 'mode' => $viewMode]) }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <flux:button wire:click="previousPeriod" icon="chevron-left" variant="subtle" class="border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-50 dark:border-none dark:bg-white/10 dark:text-white dark:hover:bg-white/15" />
                    <flux:button wire:click="currentPeriod" variant="subtle" class="border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-50 dark:border-none dark:bg-white/10 dark:text-white dark:hover:bg-white/15">{{ __('Today') }}</flux:button>
                    <flux:button wire:click="nextPeriod" icon="chevron-right" variant="subtle" class="border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-50 dark:border-none dark:bg-white/10 dark:text-white dark:hover:bg-white/15" />
                    <flux:button wire:click="openCreateModal" variant="primary" icon="plus">{{ __('New Session') }}</flux:button>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <x-ui.dashboard.panel class="border-zinc-200 bg-white p-4 text-zinc-900 dark:border-white/10 dark:bg-white/10 dark:text-white dark:backdrop-blur-sm">
                    <div class="text-xs font-medium uppercase tracking-[0.2em] text-zinc-500 dark:text-white/50">{{ __('Recurring sessions') }}</div>
                    <div class="mt-2 text-3xl font-semibold tracking-tight">{{ $this->weekSummary['sessions'] }}</div>
                    <div class="mt-1 text-sm text-zinc-600 dark:text-white/70">{{ __('Template sessions visible this :mode', ['mode' => $viewMode]) }}</div>
                </x-ui.dashboard.panel>

                <x-ui.dashboard.panel class="border-zinc-200 bg-white p-4 text-zinc-900 dark:border-white/10 dark:bg-white/10 dark:text-white dark:backdrop-blur-sm">
                    <div class="text-xs font-medium uppercase tracking-[0.2em] text-zinc-500 dark:text-white/50">{{ __('Active days') }}</div>
                    <div class="mt-2 text-3xl font-semibold tracking-tight">{{ $this->weekSummary['activeDays'] }}</div>
                    <div class="mt-1 text-sm text-zinc-600 dark:text-white/70">{{ __('Days with at least one session') }}</div>
                </x-ui.dashboard.panel>

                <x-ui.dashboard.panel class="border-zinc-200 bg-white p-4 text-zinc-900 dark:border-white/10 dark:bg-white/10 dark:text-white dark:backdrop-blur-sm">
                    <div class="text-xs font-medium uppercase tracking-[0.2em] text-zinc-500 dark:text-white/50">{{ __('Today') }}</div>
                    <div class="mt-2 text-3xl font-semibold tracking-tight">{{ $this->weekSummary['todaySessions'] }}</div>
                    <div class="mt-1 text-sm text-zinc-600 dark:text-white/70">{{ __('Sessions scheduled for today') }}</div>
                </x-ui.dashboard.panel>
            </div>
        </div>
    </section>

    <div class="flex flex-col gap-4 rounded-2xl border border-zinc-200 bg-white px-4 py-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900/40 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
        <div class="space-y-1">
            <div class="text-sm font-medium uppercase tracking-[0.2em] text-zinc-500 dark:text-zinc-400">
                {{ $viewMode === 'month' ? __('Month') : __('Week range') }}
            </div>
            <div class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">
                @if ($viewMode === 'month')
                    {{ $this->monthStart->translatedFormat('F Y') }}
                @else
                    {{ $this->weekStart->format('M j') }} - {{ $this->weekEnd->format('M j, Y') }}
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2 self-start rounded-full border border-zinc-200 bg-zinc-50 p-1 dark:border-zinc-700 dark:bg-zinc-800/60">
            <button wire:click="setViewMode('week')" class="rounded-full px-3 py-1.5 text-xs font-semibold transition-colors {{ $viewMode === 'week' ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200' }}">
                {{ __('Week') }}
            </button>
            <button wire:click="setViewMode('month')" class="rounded-full px-3 py-1.5 text-xs font-semibold transition-colors {{ $viewMode === 'month' ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200' }}">
                {{ __('Month') }}
            </button>
        </div>
    </div>

    @if ($viewMode === 'week')
        @include('components.admin.activities.partials.week-view')
    @else
        @include('components.admin.activities.partials.month-view')
    @endif

    <livewire:admin.activities.create-activity-session-form wire:key="create-activity-session-form" />
    <livewire:admin.activities.activity-session-detail-panel wire:key="activity-session-detail-panel" />
    <livewire:admin.activities.activity-session-master-modal wire:key="activity-session-master-modal" />
    <livewire:admin.activities.activity-session-cancel-modal wire:key="activity-session-cancel-modal" />
</div>
