<?php

namespace App\Livewire\Admin\CourseSessions;

use App\Models\Booking;
use App\Models\CourseSession;
use App\Models\CourseSessionException;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.app')]
class CourseSessionManager extends Component
{
    public $currentDate;

    public function mount()
    {
        $this->currentDate = now()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
    }

    public function previousWeek()
    {
        $this->currentDate = Carbon::parse($this->currentDate)->subWeek()->format('Y-m-d');
    }

    public function nextWeek()
    {
        $this->currentDate = Carbon::parse($this->currentDate)->addWeek()->format('Y-m-d');
    }

    public function currentWeek()
    {
        $this->currentDate = now()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
    }

    #[Computed]
    public function weekStart()
    {
        return Carbon::parse($this->currentDate)->startOfWeek(Carbon::MONDAY);
    }

    #[Computed]
    public function weekEnd()
    {
        return Carbon::parse($this->currentDate)->endOfWeek(Carbon::SUNDAY);
    }

    #[Computed]
    public function days()
    {
        $days = [];
        $start = $this->weekStart->copy();
        for ($i = 0; $i < 7; $i++) {
            $days[] = $start->copy()->addDays($i);
        }

        return $days;
    }

    #[Computed]
    public function sessions()
    {
        return CourseSession::with('course')
            ->where('is_cancelled', false)
            ->where('starts_at_date', '<=', $this->weekEnd->toDateString())
            ->where(function ($query) {
                $query->whereNull('ends_at_date')
                    ->orWhere('ends_at_date', '>=', $this->weekStart->toDateString());
            })
            ->get();
    }

    public function sessionsForDay($dayOfWeekIsoIndex) // 0 for Monday, 6 for Sunday
    {
        return $this->sessions->where('day_of_week', $dayOfWeekIsoIndex)->sortBy('starts_at');
    }

    #[Computed]
    public function weekSummary(): array
    {
        $sessions = $this->sessions;
        $todayIndex = now()->dayOfWeekIso - 1;

        return [
            'sessions' => $sessions->count(),
            'activeDays' => $sessions->pluck('day_of_week')->unique()->count(),
            'todaySessions' => $sessions->where('day_of_week', $todayIndex)->count(),
            'totalCapacity' => $sessions->sum('capacity'),
        ];
    }

    private ?Collection $_bookingCounts = null;

    private ?Collection $_cancelledExceptions = null;

    private function loadBookingCounts(): Collection
    {
        $sessionIds = $this->sessions->pluck('id');

        if ($sessionIds->isEmpty()) {
            return collect();
        }

        return Booking::whereIn('course_session_id', $sessionIds)
            ->where('status', 'confirmed')
            ->whereBetween('date', [$this->weekStart->format('Y-m-d'), $this->weekEnd->format('Y-m-d')])
            ->selectRaw('course_session_id, date, COUNT(*) as count')
            ->groupBy('course_session_id', 'date')
            ->get()
            ->keyBy(fn ($item) => $item->course_session_id.'-'.$item->date);
    }

    private function loadCancelledExceptions(): Collection
    {
        $sessionIds = $this->sessions->pluck('id');

        if ($sessionIds->isEmpty()) {
            return collect();
        }

        return CourseSessionException::whereIn('course_session_id', $sessionIds)
            ->where('is_cancelled', true)
            ->whereBetween('date', [$this->weekStart->format('Y-m-d'), $this->weekEnd->format('Y-m-d')])
            ->get()
            ->keyBy(fn ($item) => $item->course_session_id.'-'.$item->date);
    }

    public function getSessionStatus($session, Carbon $date): string
    {
        if ($this->_cancelledExceptions === null) {
            $this->_cancelledExceptions = $this->loadCancelledExceptions();
        }

        $key = $session->id.'-'.$date->format('Y-m-d');

        if ($session->is_cancelled || $this->_cancelledExceptions->has($key)) {
            return 'canceled';
        }

        $startDateTime = Carbon::parse($date->format('Y-m-d').' '.$session->starts_at);

        if ($startDateTime->isPast()) {
            return 'ended';
        }

        return 'setted';
    }

    public function getBookingsCount($sessionId, $date)
    {
        if ($this->_bookingCounts === null) {
            $this->_bookingCounts = $this->loadBookingCounts();
        }

        return $this->_bookingCounts->get($sessionId.'-'.$date->format('Y-m-d'))?->count ?? 0;
    }

    public function isSessionCancelled($sessionId, $date)
    {
        if ($this->_cancelledExceptions === null) {
            $this->_cancelledExceptions = $this->loadCancelledExceptions();
        }

        return $this->_cancelledExceptions->has($sessionId.'-'.$date->format('Y-m-d'));
    }

    #[On('course-session-created')]
    #[On('course-session-updated')]
    public function refreshManager()
    {
        unset($this->sessions);
        $this->_bookingCounts = null;
        $this->_cancelledExceptions = null;
    }

    public function openClassDetails($sessionId, $dateString)
    {
        $this->dispatch('open-session-details', sessionId: $sessionId, date: $dateString);
    }

    public function openAssignParticipantsModal($sessionId, $dateString)
    {
        $this->dispatch('open-assign-participants', sessionId: $sessionId, date: $dateString);
    }

    public function openCreateModal($dayIndex = null)
    {
        $date = null;
        if ($dayIndex !== null) {
            $date = $this->weekStart->copy()->addDays($dayIndex)->toDateString();
        }

        $this->dispatch('open-create-course-session', dayIndex: $dayIndex, date: $date);
        Flux::modal('create-course-session')->show();
    }

    public function render()
    {
        return view('components.admin.course-sessions.course-session-manager');
    }
}
