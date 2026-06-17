<?php

namespace App\Livewire\Admin\Events;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Member;
use App\Models\Team;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class EventParticipants extends Component
{
    use WithPagination;

    public Event $event;

    public $search = '';

    public $statusFilter = '';

    public $teamFilter = '';

    public ?int $viewingParticipantId = null;

    public ?EventParticipant $viewingParticipant = null;

    public bool $showDetailsFlyout = false;

    public ?int $removingParticipantId = null;

    public ?EventParticipant $removingParticipant = null;

    public bool $showRemoveConfirmModal = false;

    public bool $showAddModal = false;

    public string $memberSearch = '';

    public ?int $selectedMemberId = null;

    public ?int $selectedTeamId = null;

    public string $addStatus = 'approved';

    public function mount(Event $event)
    {
        $this->event = $event;
    }

    public function openAddParticipantModal()
    {
        $this->reset(['memberSearch', 'selectedMemberId', 'selectedTeamId', 'addStatus']);
        $this->addStatus = 'approved';
        $this->showAddModal = true;

        Flux::modal('add-participant-modal')->show();
    }

    public function closeAddModal()
    {
        $this->showAddModal = false;
        $this->reset(['memberSearch', 'selectedMemberId', 'selectedTeamId', 'addStatus']);
    }

    public function updatedMemberSearch()
    {
        $this->selectedMemberId = null;
    }

    public function selectMember(int $memberId)
    {
        $this->selectedMemberId = $memberId;
        $this->memberSearch = Member::find($memberId)?->name ?? '';
    }

    #[Computed]
    public function searchResults(): Collection
    {
        if ($this->memberSearch === '' || $this->memberSearch === null) {
            return collect();
        }

        $existingIds = EventParticipant::where('event_id', $this->event->id)
            ->pluck('user_id');

        return Member::query()
            ->where(function ($q) {
                $term = '%'.$this->memberSearch.'%';
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term);
            })
            ->when($existingIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $existingIds))
            ->orderBy('name')
            ->limit(20)
            ->get();
    }

    public function addParticipant()
    {
        if ($this->selectedMemberId === null) {
            $this->dispatch('toast', message: __('Please select a member.'), type: 'warning');

            return;
        }

        $member = Member::find($this->selectedMemberId);

        if ($member === null) {
            $this->dispatch('toast', message: __('Member not found.'), type: 'danger');

            return;
        }

        $exists = EventParticipant::where('event_id', $this->event->id)
            ->where('user_id', $member->id)
            ->exists();

        if ($exists) {
            $this->dispatch('toast', message: __('Member is already registered for this event.'), type: 'warning');

            return;
        }

        EventParticipant::create([
            'event_id' => $this->event->id,
            'user_id' => $member->id,
            'team_id' => $this->selectedTeamId ?: null,
            'status' => $this->addStatus,
        ]);

        Flux::modal('add-participant-modal')->close();
        $this->closeAddModal();

        $this->dispatch('toast', message: __('Participant added successfully.'), type: 'success');
    }

    public function openDetails(int $id)
    {
        $this->viewingParticipant = EventParticipant::with(['user', 'team', 'event'])->findOrFail($id);
        $this->viewingParticipantId = $id;
        $this->showDetailsFlyout = true;

        Flux::modal('participant-details-modal')->show();
    }

    public function closeDetails()
    {
        $this->viewingParticipant = null;
        $this->viewingParticipantId = null;
        $this->showDetailsFlyout = false;
    }

    public function checkIn(int $id)
    {
        $participant = EventParticipant::findOrFail($id);
        $participant->update([
            'status' => 'checked_in',
            'has_checked_in' => true,
            'checked_in_at' => now(),
        ]);

        $this->dispatch('toast', message: __('Participant checked in successfully.'), type: 'success');
    }

    public function confirmRemoval(int $id)
    {
        $this->removingParticipant = EventParticipant::with('user')->findOrFail($id);
        $this->removingParticipantId = $id;

        Flux::modal('confirm-remove-participant-modal')->show();
    }

    public function removeParticipant()
    {
        if ($this->removingParticipant === null) {
            return;
        }

        $participant = $this->removingParticipant;
        $event = $this->event;

        // Handle bracket advancement if the event is in progress
        if ($event->status === 'in_progress') {
            $activeMatch = $event->matches()
                ->where('status', 'scheduled')
                ->where(function ($q) use ($participant) {
                    $q->where('participant1_id', $participant->id)
                        ->orWhere('participant2_id', $participant->id);
                })->first();

            if ($activeMatch) {
                $winnerId = $activeMatch->participant1_id == $participant->id
                    ? $activeMatch->participant2_id
                    : $activeMatch->participant1_id;

                $activeMatch->update([
                    'winner_id' => $winnerId,
                    'status' => 'walkover',
                ]);

                if ($activeMatch->next_match_id) {
                    $nextMatch = $event->matches()->find($activeMatch->next_match_id);
                    $nextMatchCol = $activeMatch->match_number % 2 != 0 ? 'participant1_id' : 'participant2_id';
                    $nextMatch->update([$nextMatchCol => $winnerId]);
                }
            }
        }

        // Promote waitlisted participant if the event hasn't started
        if (in_array($event->status, ['open', 'draft'])) {
            $waitlisted = EventParticipant::where('event_id', $event->id)
                ->where('status', 'waitlisted')
                ->oldest()
                ->first();

            if ($waitlisted) {
                $waitlisted->update(['status' => 'pending']);
            }
        }

        $participant->delete();

        $this->closeRemoveConfirmModal();

        $this->dispatch('toast', message: __('Participant removed successfully.'), type: 'success');
    }

    public function closeRemoveConfirmModal()
    {
        Flux::modal('confirm-remove-participant-modal')->close();

        $this->removingParticipant = null;
        $this->removingParticipantId = null;
        $this->showRemoveConfirmModal = false;
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedStatusFilter()
    {
        $this->resetPage();
    }

    public function updatedTeamFilter()
    {
        $this->resetPage();
    }

    #[Computed]
    public function availableTeams()
    {
        return Team::orderBy('name')->get();
    }

    public function render()
    {
        $participants = EventParticipant::query()
            ->where('event_id', $this->event->id)
            ->with(['user', 'team'])
            ->when($this->search, function ($query) {
                $query->whereHas('user', function ($q) {
                    $q->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->statusFilter, function ($query) {
                $query->where('status', $this->statusFilter);
            })
            ->when($this->teamFilter, function ($query) {
                $query->where('team_id', $this->teamFilter);
            })
            ->latest()
            ->paginate(10);

        return view('livewire.admin.events.event-participants', [
            'participants' => $participants,
        ]);
    }
}
