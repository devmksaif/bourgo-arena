<x-ui.dashboard.page-wrapper>
    <x-ui.dashboard.page-header
        :title="__('Notification Center')"
        :subtitle="__('Manage notification types and send messages to members.')"
    />

    {{-- Stats Cards --}}
    @include('livewire.admin.notifications.partials.stats-cards')

    {{-- Notification Types --}}
    @if(auth()->user()->isStaff())
        @include('livewire.admin.notifications.partials.types-grid')
    @endif

    {{-- Compose & Send --}}
    @include('livewire.admin.notifications.partials.compose')

    {{-- History --}}
    @if(auth()->user()->isAdmin())
        @include('livewire.admin.notifications.partials.history-table')
    @endif

    {{-- Modals --}}
    @if(auth()->user()->isAdmin())
        @include('livewire.admin.notifications.partials.type-form-flyout')
        @include('livewire.admin.notifications.partials.delete-type-modal')
    @endif
    @include('livewire.admin.notifications.partials.send-confirm-modal')
</x-ui.dashboard.page-wrapper>
