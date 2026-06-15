@props([
    'title',
    'subtitle' => null,
    'change' => null,
    'wireKey',
    'data' => [],
    'chartType' => 'bar',
    'chartOptions' => null,
    'emptyIcon',
    'emptyText',
    'height' => 'h-56',
    'requirePositive' => true,
])

@php
    $hasData = $requirePositive
        ? (!empty($data['values']) && collect($data['values'])->sum() > 0)
        : !empty($data['values']);

    $jsCreateMethod = match ($chartType) {
        'line' => 'createLineChart',
        'doughnut' => 'createDoughnutChart',
        'pie' => 'createPieChart',
        default => 'createBarChart',
    };

    $jsOptions = $chartOptions ? ', ' . e($chartOptions) : '';

    $jsCheck = $requirePositive
        ? 'data.values && data.values.some(v => v > 0)'
        : 'data.values && data.values.length > 0';
@endphp

<x-ui.dashboard.panel class="lg:col-span-1">
    <div @class(['mb-1', 'flex items-center justify-between' => $change !== null])>
        <div>
            <h4 class="font-semibold text-zinc-900 dark:text-white">{{ $title }}</h4>
            @if ($subtitle)
                <p class="text-xs text-zinc-400 dark:text-zinc-500">{{ $subtitle }}</p>
            @endif
        </div>
        @if ($change !== null)
            <span @class(['text-xs font-medium', 'text-emerald-600 dark:text-emerald-400' => $change >= 0, 'text-rose-600 dark:text-rose-400' => $change < 0])>
                {{ $change >= 0 ? '+' : '' }}{{ $change }}%
            </span>
        @endif
    </div>
    <div class="relative {{ $height }}" wire:key="{{ $wireKey }}"
         x-data="{
             chart: null,
             init() {
                 this.$nextTick(() => {
                     if (this.chart) this.chart.destroy();
                     const data = {{ Js::from($data) }};
                     if ({!! $jsCheck !!}) {
                         this.chart = window.{{ $jsCreateMethod }}(this.$refs.canvas, data{!! $jsOptions !!});
                     }
                 });
             },
             destroy() {
                 if (this.chart) { this.chart.destroy(); this.chart = null; }
             }
         }"
         x-on:livewire:navigating.window="destroy()">
        @if ($hasData)
            <canvas x-ref="canvas"></canvas>
        @else
            <div class="flex h-full flex-col items-center justify-center text-center">
                <flux:icon :name="$emptyIcon" class="mx-auto mb-2 size-8 text-zinc-300 dark:text-zinc-600" />
                <p class="text-sm text-zinc-400 dark:text-zinc-500">{{ $emptyText }}</p>
            </div>
        @endif
    </div>
</x-ui.dashboard.panel>
