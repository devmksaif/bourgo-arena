<style>
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .panel-enter { animation: fadeInUp 0.45s ease-out both; }
    .panel-enter:nth-child(1) { animation-delay: 0ms; }
    .panel-enter:nth-child(2) { animation-delay: 80ms; }
    .panel-enter:nth-child(3) { animation-delay: 160ms; }
    .panel-enter:nth-child(4) { animation-delay: 240ms; }
    .panel-enter:nth-child(5) { animation-delay: 320ms; }
    .panel-enter:nth-child(6) { animation-delay: 400ms; }
    .panel-enter:nth-child(7) { animation-delay: 480ms; }
    .analytics-scroll { max-height: 320px; overflow-y: auto; }
    .analytics-scroll::-webkit-scrollbar { width: 4px; }
    .analytics-scroll::-webkit-scrollbar-track { background: transparent; }
    .analytics-scroll::-webkit-scrollbar-thumb { background: #d4d4d8; border-radius: 2px; }
    .dark .analytics-scroll::-webkit-scrollbar-thumb { background: #52525b; }
    @media (prefers-reduced-motion: reduce) {
        .panel-enter { animation: none; opacity: 1; transform: none; }
    }
</style>

<x-ui.dashboard.page-wrapper>
    <div class="space-y-6">
        <x-ui.dashboard.page-header
            :title="__('Analytics')"
            :subtitle="__('Track revenue, subscriptions, members, occupancy, and the operational signals that matter.')"
        />

        <div class="grid gap-4 md:grid-cols-2 {{ auth()->user()->isAdmin() ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }} panel-enter">
            @if(auth()->user()->isAdmin())
                <x-ui.dashboard.kpi-card
                    :label="__('Revenue (MTD)')"
                    :subtitle="__('Excludes loyalty points redemptions')"
                    :value="$kpiData['revenue_mtd'] ?? 0"
                    decimals="3"
                    unit="TND"
                    icon="banknotes"
                    color="indigo"
                    :change="$kpiData['revenue_change'] ?? 0"
                    :changeLabel="__('vs last month')"
                />
            @endif

            <x-ui.dashboard.kpi-card
                :label="__('Active Subscriptions')"
                :value="$kpiData['active_subs'] ?? 0"
                icon="credit-card"
                color="emerald"
                :change="$kpiData['subs_change'] ?? 0"
                :changeLabel="__('vs last month')"
            />

            <x-ui.dashboard.kpi-card
                :label="__('Total Members')"
                :value="$kpiData['total_members'] ?? 0"
                icon="users"
                color="blue"
                :change="$kpiData['members_change'] ?? 0"
                :changeLabel="__('vs last month')"
            />

            <x-ui.dashboard.kpi-card
                :label="__('Today\'s Occupancy')"
                :value="$kpiData['today_occupancy'] ?? 0"
                unit="avg"
                icon="chart-bar"
                color="amber"
                :change="$kpiData['occupancy_change'] ?? 0"
                :changeLabel="__('vs yesterday')"
            />
        </div>

        <div class="grid gap-6 {{ auth()->user()->isAdmin() ? 'lg:grid-cols-3' : 'lg:grid-cols-2' }} panel-enter">
            @if(auth()->user()->isAdmin())
                <x-ui.dashboard.chart-panel
                    :title="__('Revenue Trend')"
                    :change="$revenueTrend['change'] ?? 0"
                    wireKey="revenue-trend-chart"
                    :data="$revenueTrend"
                    chartType="line"
                    emptyIcon="chart-bar"
                    :emptyText="__('No revenue data yet')"
                    :requirePositive="false"
                />
            @endif

            <x-ui.dashboard.chart-panel
                :title="__('Subscription Health')"
                wireKey="subscription-health-chart"
                :data="$subscriptionDistribution"
                chartType="doughnut"
                emptyIcon="credit-card"
                :emptyText="__('No subscriptions yet')"
            />

            <x-ui.dashboard.chart-panel
                :title="__('Member Growth')"
                wireKey="member-growth-chart"
                :data="$memberGrowth"
                chartType="bar"
                emptyIcon="user-plus"
                :emptyText="__('No member data yet')"
            />
        </div>

        <div class="grid gap-6 {{ auth()->user()->isAdmin() ? 'lg:grid-cols-2' : 'lg:grid-cols-1' }} panel-enter">
            @if(auth()->user()->isAdmin())
                @php
                    $chartData = $revenueByMethod;
                    if (isset($chartData['labels'])) {
                        $cleanedLabels = [];
                        $cleanedValues = [];
                        foreach ($chartData['labels'] as $i => $label) {
                            if (preg_match('/loyalty.?points/i', $label)) {
                                continue;
                            }
                            $cleanedLabels[] = match ($label) {
                                'konnect' => __('Konnect'),
                                'cash' => __('Cash / Manual'),
                                null, '' => __('Other'),
                                default => $label,
                            };
                            $cleanedValues[] = $chartData['values'][$i] ?? 0;
                        }
                        $chartData = ['labels' => $cleanedLabels, 'values' => $cleanedValues];
                    }
                @endphp
                <x-ui.dashboard.chart-panel
                    :title="__('Revenue by Payment Method')"
                    :subtitle="__('Loyalty points redemptions are not included')"
                    wireKey="revenue-by-method-chart"
                    :data="$chartData"
                    chartType="pie"
                    emptyIcon="wallet"
                    :emptyText="__('No payment data yet')"
                    height="h-64"
                />
            @endif

            <x-ui.dashboard.chart-panel
                :title="__('Plan Distribution')"
                wireKey="plan-distribution-chart"
                :data="$planDistribution"
                chartType="bar"
                chartOptions="{ orientation: 'horizontal' }"
                emptyIcon="clipboard-document-list"
                :emptyText="__('No plan data yet')"
                height="h-64"
            />
        </div>

        <div class="grid gap-6 lg:grid-cols-3 panel-enter">
            <x-ui.dashboard.scrollable-list
                :title="__('Recent Members')"
                :route="route('admin.members')"
                emptyIcon="users"
                :emptyText="__('No members yet')"
                :hasItems="!empty($recentMembers)"
            >
                @foreach ($recentMembers as $member)
                    <div class="flex items-center gap-3 px-5 py-3 transition-all duration-150 hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                        <div class="flex size-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-zinc-600 via-zinc-700 to-zinc-900 text-[11px] font-semibold uppercase tracking-wide text-white ring-2 ring-white dark:from-zinc-700 dark:via-zinc-800 dark:to-zinc-950 dark:ring-zinc-900">
                            {{ $member['initials'] }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $member['name'] }}</p>
                            <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ __($member['plan'] ?? '—') }}</p>
                        </div>
                        <x-ui.dashboard.status-badge :status="$member['status'] ?? 'unknown'" :label="__(ucfirst($member['status'] ?? 'unknown'))" size="sm" />
                    </div>
                @endforeach
            </x-ui.dashboard.scrollable-list>

            <x-ui.dashboard.scrollable-list
                :title="__('Upcoming Events')"
                :route="route('admin.events.index')"
                emptyIcon="calendar"
                :emptyText="__('No upcoming events')"
                :hasItems="!empty($upcomingEvents)"
            >
                @foreach ($upcomingEvents as $event)
                    <div class="flex items-center gap-3 px-5 py-3 transition-all duration-150 hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                        <div class="flex size-9 shrink-0 flex-col items-center justify-center rounded-lg border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800">
                            <span class="text-[10px] font-medium uppercase leading-none text-zinc-500 dark:text-zinc-400">
                                {{ $event['start_date']?->format('M') ?? '—' }}
                            </span>
                            <span class="text-xs font-bold leading-none text-zinc-900 dark:text-white">
                                {{ $event['start_date']?->format('d') ?? '—' }}
                            </span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $event['name'] }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $event['participants_count'] }}/{{ $event['max_participants'] ?? '∞' }}
                                @if (($event['days_until'] ?? 0) > 0)
                                    &middot; {{ $event['days_until'] }}{{ __('d') }}
                                @elseif (($event['days_until'] ?? null) === 0)
                                    &middot; <span class="font-medium text-emerald-600 dark:text-emerald-400">{{ __('Today') }}</span>
                                @endif
                            </p>
                        </div>
                    </div>
                @endforeach
            </x-ui.dashboard.scrollable-list>

            <x-ui.dashboard.scrollable-list
                :title="__('Expiring Subscriptions')"
                :route="route('admin.subscriptions.expiring')"
                emptyIcon="check-circle"
                :emptyText="__('No subscriptions expiring soon')"
                :hasItems="!empty($expiringSubs)"
            >
                @foreach ($expiringSubs as $sub)
                    <div class="flex items-center justify-between px-5 py-3 transition-all duration-150 hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                        <div class="min-w-0 flex-1 pr-3">
                            <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $sub['member_name'] }}</p>
                            <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $sub['plan_name'] }}</p>
                        </div>
                        @php
                            $urgencyColor = $sub['days_remaining'] <= 1 ? 'rose' : ($sub['days_remaining'] <= 3 ? 'amber' : 'emerald');
                        @endphp
                        <x-ui.dashboard.status-badge :status="$urgencyColor" :label="$sub['days_remaining'] . __('d')" size="sm" />
                    </div>
                @endforeach
            </x-ui.dashboard.scrollable-list>
        </div>

    </div>
</x-ui.dashboard.page-wrapper>
