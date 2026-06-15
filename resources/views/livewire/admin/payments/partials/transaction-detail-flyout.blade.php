<flux:modal
    wire:model="isDetailOpen"
    variant="flyout"
    class="max-w-2xl w-full shrink-0 [&_[data-flux-modal-close]]:mt-8 [&_[data-flux-modal-close]]:me-8"
    x-on:hidden="$wire.closeDetail()"
>
    @if ($this->selectedTransaction)
        <section class="w-full px-6 py-8 md:px-8 md:py-10 space-y-10">
            <header class="flex flex-col gap-6">
                <div class="space-y-1">
                    <flux:text size="sm" variant="subtle" class="uppercase tracking-widest font-medium">{{ __('Transaction') }}</flux:text>
                    <flux:heading size="xl" class="font-bold tracking-tight break-all">{{ $this->selectedTransaction->transaction_id }}</flux:heading>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.dashboard.status-badge
                        :status="$this->selectedTransaction->payment_gateway"
                        :label="__(ucfirst(str_replace('_', ' ', $this->selectedTransaction->payment_gateway)))"
                        size="lg"
                        :color="match ($this->selectedTransaction->payment_gateway) {
                            'konnect' => 'green',
                            'manual_admin' => 'amber',
                            default => 'zinc',
                        }"
                    />
                    <x-ui.dashboard.status-badge
                        :status="$this->selectedTransaction->transaction_status"
                        :label="__(ucfirst($this->selectedTransaction->transaction_status))"
                        size="lg"
                        :color="match ($this->selectedTransaction->transaction_status) {
                            'success' => 'green',
                            'pending' => 'amber',
                            'failed' => 'red',
                            default => 'zinc',
                        }"
                    />
                </div>
            </header>

            <div class="flex flex-wrap gap-x-12 gap-y-6 rounded-2xl bg-zinc-50/50 p-6 dark:bg-zinc-900/30">
                <div class="space-y-1">
                    <flux:text size="sm" variant="subtle" class="uppercase tracking-widest font-medium">{{ __('Amount') }}</flux:text>
                    <div class="flex items-center gap-2 font-semibold text-zinc-900 dark:text-white text-lg">
                        <span>{{ number_format((float) $this->selectedTransaction->amount, 3) }}</span>
                        <span class="text-xs text-zinc-400 font-normal">{{ __('TND') }}</span>
                    </div>
                </div>
                <div class="space-y-1">
                    <flux:text size="sm" variant="subtle" class="uppercase tracking-widest font-medium">{{ __('Gateway') }}</flux:text>
                    <div class="flex items-center gap-2 font-semibold text-zinc-900 dark:text-white">
                        <flux:icon name="credit-card" variant="mini" class="size-4 text-zinc-400" />
                        <span>{{ __(ucfirst(str_replace('_', ' ', $this->selectedTransaction->payment_gateway))) }}</span>
                    </div>
                </div>
                <div class="space-y-1">
                    <flux:text size="sm" variant="subtle" class="uppercase tracking-widest font-medium">{{ __('Date & Time') }}</flux:text>
                    <div class="flex items-center gap-2 font-semibold text-zinc-900 dark:text-white">
                        <flux:icon name="calendar" variant="mini" class="size-4 text-zinc-400" />
                        <span>{{ $this->selectedTransaction->created_at?->format('M d, Y — H:i') }}</span>
                    </div>
                </div>
            </div>

            @if ($this->selectedTransaction->user)
                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <flux:heading size="sm" class="uppercase tracking-widest text-zinc-500">{{ __('User') }}</flux:heading>
                        <flux:separator class="flex-1" variant="subtle" />
                    </div>
                    <div class="rounded-2xl border border-zinc-100 bg-zinc-50/30 p-5 dark:border-zinc-800 dark:bg-zinc-900/10">
                        <div class="flex items-center gap-4">
                            <div class="flex size-12 shrink-0 items-center justify-center rounded-full bg-white shadow-sm dark:bg-zinc-800">
                                <flux:icon name="user-circle" class="size-6 text-zinc-400" />
                            </div>
                            <div class="min-w-0">
                                <flux:text class="font-semibold text-zinc-900 dark:text-white">{{ $this->selectedTransaction->user->name }}</flux:text>
                                <flux:text size="sm" variant="subtle" class="mt-0.5">{{ $this->selectedTransaction->user->email }}</flux:text>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="space-y-4">
                <div class="flex items-center gap-2">
                    <flux:heading size="sm" class="uppercase tracking-widest text-zinc-500">{{ __('Metadata') }}</flux:heading>
                    <flux:separator class="flex-1" variant="subtle" />
                </div>
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
                    <div class="space-y-1">
                        <dt class="text-zinc-500 dark:text-zinc-400 font-medium">{{ __('IP Address') }}</dt>
                        <dd class="text-zinc-900 dark:text-zinc-100 font-medium">{{ $this->selectedTransaction->ip_address ?? '—' }}</dd>
                    </div>
                    <div class="space-y-1">
                        <dt class="text-zinc-500 dark:text-zinc-400 font-medium">{{ __('Gateway Reference') }}</dt>
                        <dd class="text-zinc-900 dark:text-zinc-100 font-medium truncate">{{ $this->selectedTransaction->external_gateway_reference ?? '—' }}</dd>
                    </div>
                    <div class="space-y-1">
                        <dt class="text-zinc-500 dark:text-zinc-400 font-medium">{{ __('User Agent') }}</dt>
                        <dd class="text-zinc-900 dark:text-zinc-100 break-words font-medium text-xs">{{ $this->selectedTransaction->user_agent ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        </section>
    @endif
</flux:modal>
