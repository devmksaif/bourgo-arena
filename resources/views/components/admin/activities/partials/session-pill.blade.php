@php
    $pillClasses = match ($status) {
        'canceled' => 'bg-red-100 text-red-700 dark:bg-red-950/30 dark:text-red-300 line-through',
        'validated' => 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-500',
        default => $isReserved
            ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/30 dark:text-amber-300'
            : 'bg-blue-100 text-blue-800 dark:bg-blue-950/30 dark:text-blue-300 hover:bg-blue-200 dark:hover:bg-blue-950/50',
    };
@endphp

<button
    type="button"
    wire:click="openSessionDetails({{ $session->id }}, '{{ $date->toDateString() }}')"
    class="block w-full truncate rounded-md px-2 py-1 text-left text-[11px] font-medium leading-tight transition-colors {{ $pillClasses }}"
>
    <span class="tabular-nums">{{ \Carbon\Carbon::parse($session->starts_at)->format('H:i') }}</span>
    <span class="mx-1 opacity-50">&middot;</span>
    <span>{{ $session->duration_minutes }}{{ __('min') }}</span>
</button>
