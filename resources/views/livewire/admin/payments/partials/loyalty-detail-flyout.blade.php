<flux:modal
    wire:model="isLoyaltyDetailOpen"
    variant="flyout"
    class="max-w-2xl w-full shrink-0 [&_[data-flux-modal-close]]:mt-8 [&_[data-flux-modal-close]]:me-8"
    x-on:hidden="$wire.closeLoyaltyDetail()"
>
    @if ($this->selectedLoyaltyPayment)
        <section class="w-full px-6 py-8 md:px-8 md:py-10 space-y-10">
            <header class="flex flex-col gap-6">
                <div class="space-y-1">
                    <flux:text size="sm" variant="subtle" class="uppercase tracking-widest font-medium">{{ __('Loyalty Payment') }}</flux:text>
                    <flux:heading size="xl" class="font-bold tracking-tight break-all">{{ $this->selectedLoyaltyPayment->payment_reference }}</flux:heading>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.dashboard.status-badge :status="$this->selectedLoyaltyPayment->gateway" :label="__('Loyalty Points')" size="lg" color="blue" />
                    <x-ui.dashboard.status-badge
                        :status="$this->selectedLoyaltyPayment->status"
                        :label="__(ucfirst($this->selectedLoyaltyPayment->status))"
                        size="lg"
                        :color="match ($this->selectedLoyaltyPayment->status) {
                            'paid' => 'green',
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
                        <span>{{ number_format((float) $this->selectedLoyaltyPayment->amount, 3) }}</span>
                        <span class="text-xs text-zinc-400 font-normal">{{ __('TND') }}</span>
                    </div>
                </div>
                <div class="space-y-1">
                    <flux:text size="sm" variant="subtle" class="uppercase tracking-widest font-medium">{{ __('Type') }}</flux:text>
                    <div class="flex items-center gap-2 font-semibold text-zinc-900 dark:text-white">
                        <flux:icon name="credit-card" variant="mini" class="size-4 text-zinc-400" />
                        <span>{{ __(ucfirst($this->selectedLoyaltyPayment->type)) }}</span>
                    </div>
                </div>
                <div class="space-y-1">
                    <flux:text size="sm" variant="subtle" class="uppercase tracking-widest font-medium">{{ __('Date & Time') }}</flux:text>
                    <div class="flex items-center gap-2 font-semibold text-zinc-900 dark:text-white">
                        <flux:icon name="calendar" variant="mini" class="size-4 text-zinc-400" />
                        <span>{{ $this->selectedLoyaltyPayment->created_at?->format('M d, Y — H:i') }}</span>
                    </div>
                </div>
            </div>

            @if ($this->selectedLoyaltyAuditLog)
                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <flux:heading size="sm" class="uppercase tracking-widest text-zinc-500">{{ __('Points Usage') }}</flux:heading>
                        <flux:separator class="flex-1" variant="subtle" />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="rounded-2xl border border-zinc-100 bg-zinc-50/30 p-5 dark:border-zinc-800 dark:bg-zinc-900/10">
                            <flux:text size="sm" variant="subtle" class="uppercase tracking-widest font-medium mb-2">{{ __('Points Used') }}</flux:text>
                            <div class="flex items-center gap-2">
                                <flux:icon name="arrow-trending-down" variant="mini" class="size-5 text-red-500" />
                                <flux:text class="text-xl font-bold text-red-600 dark:text-red-400">{{ abs($this->selectedLoyaltyAuditLog->points_changed) }}</flux:text>
                            </div>
                            <flux:text size="sm" variant="subtle" class="mt-1">{{ __('Rate') }}: {{ $this->selectedLoyaltyAuditLog->metadata['conversion_rate'] ?? 100 }} {{ __('pts = 1 TND') }}</flux:text>
                        </div>
                        <div class="rounded-2xl border border-zinc-100 bg-zinc-50/30 p-5 dark:border-zinc-800 dark:bg-zinc-900/10">
                            <flux:text size="sm" variant="subtle" class="uppercase tracking-widest font-medium mb-2">{{ __('Balance Before') }}</flux:text>
                            <flux:text class="text-xl font-bold text-zinc-900 dark:text-white">{{ $this->selectedLoyaltyAuditLog->balance_before }}</flux:text>
                        </div>
                        <div class="rounded-2xl border border-zinc-100 bg-zinc-50/30 p-5 dark:border-zinc-800 dark:bg-zinc-900/10">
                            <flux:text size="sm" variant="subtle" class="uppercase tracking-widest font-medium mb-2">{{ __('Balance After') }}</flux:text>
                            <flux:text class="text-xl font-bold text-zinc-900 dark:text-white">{{ $this->selectedLoyaltyAuditLog->balance_after }}</flux:text>
                        </div>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <flux:heading size="sm" class="uppercase tracking-widest text-zinc-500">{{ __('Item') }}</flux:heading>
                        <flux:separator class="flex-1" variant="subtle" />
                    </div>
                    <div class="rounded-2xl border border-zinc-100 bg-zinc-50/30 p-5 dark:border-zinc-800 dark:bg-zinc-900/10">
                        <div class="flex items-start gap-4">
                            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm dark:bg-zinc-800">
                                <flux:icon name="sparkles" class="size-6 text-zinc-400" />
                            </div>
                            <div class="min-w-0">
                                <flux:text class="font-semibold text-zinc-900 dark:text-white">
                                    {{ $this->selectedLoyaltyPayment->reservation?->activity?->title ?? $this->selectedLoyaltyPayment->subscription?->plan?->name ?? '—' }}
                                </flux:text>
                                <flux:text size="sm" variant="subtle" class="mt-0.5">{{ __(ucfirst($this->selectedLoyaltyPayment->type)) }}</flux:text>
                            </div>
                        </div>
                    </div>
                    @if ($this->selectedLoyaltyAuditLog)
                        <dl class="grid grid-cols-1 gap-3 text-sm">
                            <div class="space-y-1">
                                <dt class="text-zinc-500 dark:text-zinc-400 font-medium">{{ __('Source') }}</dt>
                                <dd class="text-zinc-900 dark:text-zinc-100 font-medium">{{ class_basename($this->selectedLoyaltyAuditLog->source_type) }} #{{ $this->selectedLoyaltyAuditLog->source_id }}</dd>
                            </div>
                        </dl>
                    @endif
                </div>
                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <flux:heading size="sm" class="uppercase tracking-widest text-zinc-500">{{ __('Member') }}</flux:heading>
                        <flux:separator class="flex-1" variant="subtle" />
                    </div>
                    <div class="rounded-2xl border border-zinc-100 bg-zinc-50/30 p-5 dark:border-zinc-800 dark:bg-zinc-900/10">
                        <div class="flex items-center gap-4">
                            <x-ui.dashboard.member-avatar :member="$this->selectedLoyaltyPayment->member" size="lg" rounded="xl" />
                            <div>
                                <flux:text size="lg" class="font-semibold text-zinc-900 dark:text-white leading-none">{{ $this->selectedLoyaltyPayment->member?->name ?? __('Unknown') }}</flux:text>
                                <flux:text variant="subtle" size="sm" class="mt-1">{{ $this->selectedLoyaltyPayment->member?->email }}</flux:text>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="flex items-center gap-2">
                    <flux:heading size="sm" class="uppercase tracking-widest text-zinc-500">{{ __('Metadata') }}</flux:heading>
                    <flux:separator class="flex-1" variant="subtle" />
                </div>
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
                    <div class="space-y-1">
                        <dt class="text-zinc-500 dark:text-zinc-400 font-medium">{{ __('IP Address') }}</dt>
                        <dd class="text-zinc-900 dark:text-zinc-100 font-medium">{{ $this->selectedLoyaltyPayment->ip_address ?? '—' }}</dd>
                    </div>
                    <div class="space-y-1">
                        <dt class="text-zinc-500 dark:text-zinc-400 font-medium">{{ __('Country') }}</dt>
                        <dd class="text-zinc-900 dark:text-zinc-100 font-medium">{{ $this->selectedLoyaltyPayment->country_code ?? '—' }}</dd>
                    </div>
                    <div class="space-y-1">
                        <dt class="text-zinc-500 dark:text-zinc-400 font-medium">{{ __('City') }}</dt>
                        <dd class="text-zinc-900 dark:text-zinc-100 font-medium">{{ $this->selectedLoyaltyPayment->city ?? '—' }}</dd>
                    </div>
                    <div class="space-y-1">
                        <dt class="text-zinc-500 dark:text-zinc-400 font-medium">{{ __('Payment Reference') }}</dt>
                        <dd class="text-zinc-900 dark:text-zinc-100 font-medium truncate">{{ $this->selectedLoyaltyPayment->payment_reference }}</dd>
                    </div>
                    <div class="space-y-1">
                        <dt class="text-zinc-500 dark:text-zinc-400 font-medium">{{ __('Gateway Transaction ID') }}</dt>
                        <dd class="text-zinc-900 dark:text-zinc-100 font-medium truncate">{{ $this->selectedLoyaltyPayment->gateway_transaction_id ?? '—' }}</dd>
                    </div>
                    <div class="space-y-1">
                        <dt class="text-zinc-500 dark:text-zinc-400 font-medium">{{ __('Verified At') }}</dt>
                        <dd class="text-zinc-900 dark:text-zinc-100 font-medium">{{ $this->selectedLoyaltyPayment->verified_at?->format('M d, Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        </section>
    @endif
</flux:modal>
