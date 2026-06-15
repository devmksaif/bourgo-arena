@props([
    'title',
    'route' => null,
    'emptyIcon' => 'inbox',
    'emptyText',
    'hasItems' => false,
])

<x-ui.dashboard.panel padding="p-0" class="overflow-hidden flex flex-col">
    <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-3.5 dark:border-zinc-700">
        <h4 class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $title }}</h4>
        @if ($route)
            <a href="{{ $route }}" wire:navigate class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400 dark:hover:text-indigo-300">
                {{ __('View all') }} &rarr;
            </a>
        @endif
    </div>

    @if ($hasItems)
        <div class="analytics-scroll flex-1 divide-y divide-zinc-100 dark:divide-zinc-800">
            {{ $slot }}
        </div>
    @else
        <div class="flex flex-col items-center justify-center px-5 py-10 text-center">
            <flux:icon :name="$emptyIcon" class="mx-auto mb-2 size-8 text-zinc-300 dark:text-zinc-600" />
            <p class="text-sm text-zinc-400 dark:text-zinc-500">{{ $emptyText }}</p>
        </div>
    @endif
</x-ui.dashboard.panel>
