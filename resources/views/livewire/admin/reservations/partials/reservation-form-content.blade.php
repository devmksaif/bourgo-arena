@php
    $prefix = $prefix ?? 'create';
    $selectedSession = $selectedSession ?? null;
    $infoBoxText = $infoBoxText ?? __('The reservation will be created directly with a paid payment status.');
@endphp

<div class="mt-6 grid gap-6 grid-cols-1 items-start">
    <div class="space-y-3 w-full">
        <flux:label>{{ __('Client') }}</flux:label>
        <flux:input
            wire:model.live.debounce.300ms="memberSearch"
            type="search"
            :placeholder="__('Search by name, email, phone, or parent info...')"
            icon="magnifying-glass"
        />
        <select class="w-full text-base h-48 rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900"
            wire:model="{{ $prefix }}MemberId" required size="6">
            @if ($prefix === 'create' && $this->memberList->isEmpty())
                <option value="" disabled>{{ __('No clients available') }}</option>
            @else
                <option value="">{{ __('Select a client') }}</option>
                @foreach ($this->memberList as $member)
                    <option value="{{ $member->id }}">
                        {{ $member->name }}
                        @if($member->isChild())
                            {{ __('(child of :parent)', ['parent' => $member->parent?->name ?? '—']) }}
                        @endif
                        — {{ $member->fallback_email ?? $member->email ?? __('No email') }}
                    </option>
                @endforeach
            @endif
        </select>
        <div class="min-h-[20px]"><flux:error name="{{ $prefix }}MemberId" /></div>
    </div>

    <div class="space-y-3 w-full">
        <flux:label>{{ __('Activity / Court') }}</flux:label>
        <flux:select class="w-full text-base h-12" wire:model.live="{{ $prefix }}ActivityId" required searchable :placeholder="__('Search and select a court...')">
            @if ($this->activities->isEmpty())
                <option value="" disabled>{{ __('No activities/courts available') }}</option>
            @else
                <option value="">{{ __('Select a court') }}</option>
                @foreach ($this->activities as $activity)
                    <option value="{{ $activity->id }}">{{ $activity->title }} — {{ $activity->service?->name }}</option>
                @endforeach
            @endif
        </flux:select>
        <div class="min-h-[20px]"><flux:error name="{{ $prefix }}ActivityId" /></div>
    </div>

    <div class="space-y-3 w-full">
        <flux:label>{{ __('Reservation Date') }}</flux:label>
        <flux:input type="date" class="w-full text-base h-12" wire:model.live="{{ $prefix }}Date" required />
        <div class="min-h-[20px]"><flux:error name="{{ $prefix }}Date" /></div>
    </div>

    <div class="space-y-3 w-full">
        <flux:label>{{ __('Available Slot') }}</flux:label>
        <flux:select class="w-full text-base h-12"
            wire:model.live="{{ $prefix }}ActivitySessionId"
            :disabled="$this->{$prefix . 'ActivityId'} === null"
            required
        >
            <option value="">{{ __('Select a session') }}</option>
            @foreach ($availableSessions as $session)
                <option value="{{ $session->id }}">
                    {{ Carbon\Carbon::getDays()[$session->day_of_week] ?? '' }} — {{ substr($session->starts_at, 0, 5) }}
                    ({{ $session->duration_minutes }} {{ __('min') }} / {{ __('Capacity') }}: {{ $session->activity?->capacity }})
                </option>
            @endforeach
        </flux:select>
        <div class="min-h-[20px]"><flux:error name="{{ $prefix }}ActivitySessionId" /></div>

        @if ($selectedSession !== null)
            <x-ui.dashboard.panel class="bg-zinc-50 text-base text-zinc-700 dark:bg-zinc-900/50 dark:text-zinc-300">
                <div class="font-medium text-zinc-900 dark:text-zinc-100 mb-1">{{ __('Selected session') }}</div>
                <div class="mb-1">{{ Carbon\Carbon::getDays()[$selectedSession->day_of_week] ?? '' }} — {{ substr($selectedSession->starts_at, 0, 5) }}</div>
                <div class="text-sm text-zinc-600">{{ __('Duration') }}: {{ $selectedSession->duration_minutes }} {{ __('min') }} · {{ __('Capacity') }}: {{ $selectedSession->activity?->capacity }}</div>
            </x-ui.dashboard.panel>
        @endif
    </div>
</div>

<div class="mt-5 rounded-2xl border border-dashed border-zinc-200 bg-white p-4 text-sm text-zinc-500 dark:border-zinc-700 dark:bg-zinc-900/40">
    {{ $infoBoxText }}
</div>
