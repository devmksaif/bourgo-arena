<x-ui.dashboard.page-wrapper>
    <x-ui.dashboard.page-header
        :title="__('Payments Audit')"
        :subtitle="__('Review payment transactions, inspect encrypted payloads, and export the current audit trail.')"
    >
        <x-slot name="actions">
            <div class="flex items-center gap-2">
                <flux:button
                    variant="ghost"
                    icon="arrow-down-tray"
                    wire:click="openExportConfirmModal('csv')"
                    wire:loading.attr="disabled"
                    wire:target="openExportConfirmModal,confirmExport"
                >
                    {{ __('Export CSV') }}
                </flux:button>
                <flux:button
                    variant="primary"
                    icon="arrow-down-tray"
                    wire:click="openExportConfirmModal('pdf')"
                    wire:loading.attr="disabled"
                    wire:target="openExportConfirmModal,confirmExport"
                >
                    {{ __('Export PDF') }}
                </flux:button>
            </div>
        </x-slot>
    </x-ui.dashboard.page-header>

    <x-ui.filter-row>
        <x-slot name="search">
            <flux:input
                wire:model.live.debounce.300ms="search"
                type="search"
                :label="__('Search')"
                :placeholder="$activeTab === 'loyalty' ? __('Member name or email') : __('User name or email')"
                icon="magnifying-glass"
            />
        </x-slot>

        <x-slot name="controls">
            <div class="flex flex-wrap items-center gap-3 w-full lg:w-auto">
                <flux:button
                    size="sm"
                    wire:click="$set('activeTab', 'konnect')"
                    :variant="$activeTab === 'konnect' ? 'primary' : 'ghost'"
                >
                    {{ __('Konnect Gateway') }}
                </flux:button>

                <flux:button
                    size="sm"
                    wire:click="$set('activeTab', 'manual')"
                    :variant="$activeTab === 'manual' ? 'primary' : 'ghost'"
                >
                    {{ __('Dashboard Confirmations') }}
                </flux:button>

                <flux:button
                    size="sm"
                    wire:click="$set('activeTab', 'loyalty')"
                    :variant="$activeTab === 'loyalty' ? 'primary' : 'ghost'"
                >
                    {{ __('Loyalty Points') }}
                </flux:button>
            </div>
        </x-slot>
    </x-ui.filter-row>

    {{-- Payment Tabs (Konnect + Manual) --}}
    @if ($activeTab !== 'loyalty')
        <x-ui.dashboard.table-shell loading-targets="search,activeTab" :has-rows="$logs->count() > 0">
            <x-slot name="loading">
                <flux:skeleton class="h-12 w-full" />
                <flux:skeleton class="h-12 w-full" />
                <flux:skeleton class="h-12 w-full" />
            </x-slot>

            <x-slot name="empty">
                <x-ui.dashboard.empty-state
                    table
                    icon="receipt-percent"
                    :title="__('No payment transactions found')"
                    :subtitle="__('Try adjusting the search or status filters.')"
                />
            </x-slot>

            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/80">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-zinc-700 dark:text-zinc-200">{{ __('Txn ID') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-zinc-700 dark:text-zinc-200">{{ __('User') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-zinc-700 dark:text-zinc-200">{{ __('Amount') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-zinc-700 dark:text-zinc-200">{{ __('Gateway') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-zinc-700 dark:text-zinc-200">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-zinc-700 dark:text-zinc-200">{{ __('Created') }}</th>
                        <th class="px-4 py-3 text-right font-medium text-zinc-700 dark:text-zinc-200">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 bg-white dark:divide-zinc-800 dark:bg-zinc-900/40">
                    @foreach ($logs as $log)
                        <tr wire:key="payment-audit-row-{{ $log->id }}" class="transition-colors hover:bg-zinc-50 dark:hover:bg-zinc-800/70">
                            <td class="px-4 py-4 align-top font-medium text-zinc-900 dark:text-zinc-100">
                                {{ $log->transaction_id }}
                            </td>
                            <td class="px-4 py-4 align-top text-zinc-600 dark:text-zinc-300">
                                <div class="flex flex-col">
                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $log->user?->name ?? __('Guest') }}</span>
                                    <span class="text-xs text-zinc-500">{{ $log->user?->email ?? __('No email available') }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-4 align-top text-zinc-600 dark:text-zinc-300">
                                <div class="flex flex-col">
                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ number_format((float) $log->amount, 3) }} {{ __('TND') }}</span>
                                    <span class="text-xs text-zinc-500">{{ __('Recorded :date', ['date' => $log->created_at?->format('M d, Y') ?? '—']) }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-4 align-top text-zinc-600 dark:text-zinc-300">
                                <span class="inline-flex rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-medium capitalize text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                    {{ __($log->payment_gateway) }}
                                </span>
                            </td>
                            <td class="px-4 py-4 align-top">
                                <x-ui.dashboard.status-badge
                                    :status="$log->transaction_status"
                                    :label="__(ucfirst($log->transaction_status))"
                                    :color="match ($log->transaction_status) {
                                        'pending' => 'amber',
                                        'success' => 'green',
                                        'failed' => 'red',
                                        default => 'zinc',
                                    }"
                                />
                            </td>
                            <td class="px-4 py-4 align-top text-zinc-600 dark:text-zinc-300">
                                <div class="flex flex-col">
                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $log->created_at?->format('M d, Y') }}</span>
                                    <span class="text-xs text-zinc-500">{{ $log->created_at?->format('H:i:s') }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-4 align-top text-right">
                                <x-ui.dashboard.row-actions>
                                    <flux:dropdown wire:key="payment-audit-dropdown-{{ $log->id }}" position="bottom" align="end">
                                        <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" />
                                        <flux:menu>
                                            <flux:menu.item icon="eye" wire:click="openDetail({{ $log->id }})">
                                                {{ __('View Details') }}
                                            </flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </x-ui.dashboard.row-actions>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($logs->hasPages())
            <x-slot name="pagination">
                    {{ $logs->links() }}
            </x-slot>
            @endif

        </x-ui.dashboard.table-shell>
    @endif

    {{-- Loyalty Points Tab --}}
    @if ($activeTab === 'loyalty')
        <x-ui.dashboard.table-shell loading-targets="search,activeTab" :has-rows="$loyaltyPayments->count() > 0">
            <x-slot name="loading">
                <flux:skeleton class="h-12 w-full" />
                <flux:skeleton class="h-12 w-full" />
                <flux:skeleton class="h-12 w-full" />
            </x-slot>

            <x-slot name="empty">
                <x-ui.dashboard.empty-state
                    table
                    icon="receipt-percent"
                    :title="__('No loyalty payments found')"
                    :subtitle="__('Payments made using loyalty points for reservations or subscriptions will appear here.')"
                />
            </x-slot>

            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/80">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-zinc-700 dark:text-zinc-200">{{ __('Member') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-zinc-700 dark:text-zinc-200">{{ __('Item') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-zinc-700 dark:text-zinc-200">{{ __('Amount') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-zinc-700 dark:text-zinc-200">{{ __('Gateway') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-zinc-700 dark:text-zinc-200">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-zinc-700 dark:text-zinc-200">{{ __('Date') }}</th>
                        <th class="px-4 py-3 text-right font-medium text-zinc-700 dark:text-zinc-200">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 bg-white dark:divide-zinc-800 dark:bg-zinc-900/40">
                    @foreach ($loyaltyPayments as $payment)
                        <tr wire:key="loyalty-payment-row-{{ $payment->id }}" class="transition-colors hover:bg-zinc-50 dark:hover:bg-zinc-800/70">
                            <td class="px-4 py-4 align-top text-zinc-600 dark:text-zinc-300">
                                <div class="flex items-center gap-3">
                                    <x-ui.dashboard.member-avatar :member="$payment->member" size="sm" />
                                    <div class="min-w-0 space-y-1">
                                        <span class="block truncate font-medium text-zinc-900 dark:text-zinc-100">{{ $payment->member?->name ?? __('Unknown') }}</span>
                                        <span class="block truncate text-xs text-zinc-500">{{ $payment->member?->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 align-top text-zinc-600 dark:text-zinc-300">
                                <div class="flex flex-col">
                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $payment->reservation?->activity?->title ?? $payment->subscription?->plan?->name ?? '—' }}</span>
                                    <span class="text-xs text-zinc-500">{{ __(ucfirst($payment->type)) }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-4 align-top text-zinc-600 dark:text-zinc-300">
                                <div class="flex flex-col">
                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ number_format((float) $payment->amount, 3) }} {{ __('TND') }}</span>
                                    <span class="text-xs text-zinc-500">{{ __('Country') }}: {{ $payment->country_code ?? '—' }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-4 align-top">
                                <x-ui.dashboard.status-badge
                                    :status="$payment->gateway"
                                    :label="__('Loyalty Points')"
                                    color="blue"
                                />
                            </td>
                            <td class="px-4 py-4 align-top">
                                <x-ui.dashboard.status-badge
                                    :status="$payment->status"
                                    :label="__(ucfirst($payment->status))"
                                    :color="match ($payment->status) {
                                        'paid' => 'green',
                                        'pending' => 'amber',
                                        'failed' => 'red',
                                        default => 'zinc',
                                    }"
                                />
                            </td>
                            <td class="px-4 py-4 align-top text-zinc-600 dark:text-zinc-300">
                                <div class="flex flex-col">
                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $payment->created_at?->format('M d, Y') }}</span>
                                    <span class="text-xs text-zinc-500">{{ $payment->created_at?->format('H:i') }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-4 align-top text-right">
                                <x-ui.dashboard.row-actions>
                                    <flux:dropdown wire:key="loyalty-payment-dropdown-{{ $payment->id }}" position="bottom" align="end">
                                        <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" />
                                        <flux:menu>
                                            <flux:menu.item icon="eye" wire:click="openLoyaltyDetail({{ $payment->id }})">
                                                {{ __('View Details') }}
                                            </flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </x-ui.dashboard.row-actions>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($loyaltyPayments->hasPages())
                <x-slot name="pagination">
                    {{ $loyaltyPayments->links() }}
                </x-slot>
            @endif

        </x-ui.dashboard.table-shell>
    @endif

    @include('livewire.admin.payments.partials.transaction-detail-flyout')

    @include('livewire.admin.payments.partials.loyalty-detail-flyout')

    <x-ui.confirm-modal
        wire:model.self="showExportConfirmModal"
        :title="__('Confirm export')"
        cancel-action="closeExportConfirmModal"
        confirm-action="confirmExport"
        :confirm-text="__('Start export')"
        confirm-icon="arrow-down-tray"
        loading-target="confirmExport"
    >
        <div class="space-y-4">
            <flux:text variant="subtle">
                {{ $exportFormat === 'pdf'
                    ? __('This will generate a PDF report of the selected payment types.')
                    : __('This will generate a CSV report of the selected payment types.') }}
            </flux:text>

            <div>
                <flux:label>{{ __('Payment types to include') }}</flux:label>
                <div class="mt-2 space-y-2">
                    <label class="flex items-center gap-2">
                        <flux:checkbox wire:model="exportTypes" value="konnect" />
                        <span class="text-sm">{{ __('Konnect Gateway') }}</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <flux:checkbox wire:model="exportTypes" value="manual" />
                        <span class="text-sm">{{ __('Dashboard Confirmations') }}</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <flux:checkbox wire:model="exportTypes" value="loyalty" />
                        <span class="text-sm">{{ __('Loyalty Points') }}</span>
                    </label>
                </div>
            </div>
        </div>
    </x-ui.confirm-modal>
</x-ui.dashboard.page-wrapper>
