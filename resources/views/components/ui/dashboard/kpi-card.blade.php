@props([
    'label',
    'subtitle' => null,
    'value' => 0,
    'decimals' => 0,
    'unit' => null,
    'icon' => null,
    'color' => 'indigo',
    'change' => null,
    'changeLabel' => null,
])

@php
    $iconBg = match ($color) {
        'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
        'blue' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400',
        'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400',
        default => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400',
    };
@endphp

<x-ui.dashboard.panel padding="p-5">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</p>
            @if ($subtitle)
                <p class="text-xs text-zinc-400 dark:text-zinc-500">{{ $subtitle }}</p>
            @endif
            <h3 class="mt-2 text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">
                {{ number_format($value, $decimals) }}
                @if ($unit)
                    <span class="text-lg font-normal text-zinc-400"> {{ $unit }}</span>
                @endif
            </h3>
        </div>
        @if ($icon)
            <div class="flex size-12 items-center justify-center rounded-full {{ $iconBg }}">
                <flux:icon :name="$icon" class="size-6" />
            </div>
        @endif
    </div>

    @if ($change !== null && $changeLabel)
        <div class="mt-4 flex items-center text-sm">
            <span @class([
                'flex items-center font-medium',
                'text-emerald-600 dark:text-emerald-400' => $change >= 0,
                'text-rose-600 dark:text-rose-400' => $change < 0,
            ])>
                @if ($change >= 0)
                    <flux:icon.arrow-up-right class="mr-1 size-4" />
                @else
                    <flux:icon.arrow-down-right class="mr-1 size-4" />
                @endif
                {{ abs($change) }}%
            </span>
            <span class="ml-2 text-zinc-500 dark:text-zinc-400">{{ $changeLabel }}</span>
        </div>
    @endif
</x-ui.dashboard.panel>
