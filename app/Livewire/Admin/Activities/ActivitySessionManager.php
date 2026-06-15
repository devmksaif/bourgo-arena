<?php

namespace App\Livewire\Admin\Activities;

use App\Models\Activity;
use App\Models\ActivitySessionException;
use App\Models\ApiReservation;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ActivitySessionManager extends Component
{
    public Activity $activity;

    public $currentDate;

    public string $viewMode = 'week';

    public function mount(Activity $activity): void
    {
        $this->activity = $activity;
        $this->currentDate = now()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = $mode;
        if ($mode === 'month') {
            $this->currentDate = now()->startOfMonth()->format('Y-m-d');
        } else {
            $this->currentDate = now()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
        }
    }

    public function previousPeriod(): void
    {
        $this->currentDate = $this->viewMode === 'month'
            ? Carbon::parse($this->currentDate)->subMonth()->startOfMonth()->format('Y-m-d')
            : Carbon::parse($this->currentDate)->subWeek()->format('Y-m-d');
    }

    public function nextPeriod(): void
    {
        $this->currentDate = $this->viewMode === 'month'
            ? Carbon::parse($this->currentDate)->addMonth()->startOfMonth()->format('Y-m-d')
            : Carbon::parse($this->currentDate)->addWeek()->format('Y-m-d');
    }

    public function currentPeriod(): void
    {
        $this->currentDate = $this->viewMode === 'month'
            ? now()->startOfMonth()->format('Y-m-d')
            : now()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
    }

    #[Computed]
    public function weekStart(): Carbon
    {
        return Carbon::parse($this->currentDate)->startOfWeek(Carbon::MONDAY);
    }

    #[Computed]
    public function weekEnd(): Carbon
    {
        return Carbon::parse($this->currentDate)->endOfWeek(Carbon::SUNDAY);
    }

    #[Computed]
    public function monthStart(): Carbon
    {
        return Carbon::parse($this->currentDate)->startOfMonth();
    }

    #[Computed]
    public function monthEnd(): Carbon
    {
        return Carbon::parse($this->currentDate)->endOfMonth();
    }

    #[Computed]
    public function weeks(): array
    {
        $start = $this->monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $end = $this->monthEnd->copy()->endOfWeek(Carbon::SUNDAY);
        $weeks = [];
        $current = $start->copy();

        while ($current->lte($end)) {
            $week = [];
            for ($d = 0; $d < 7; $d++) {
                $week[] = $current->copy();
                $current->addDay();
            }
            $weeks[] = $week;
        }

        return $weeks;
    }

    #[Computed]
    public function days(): array
    {
        $days = [];
        $start = $this->weekStart->copy();
        for ($i = 0; $i < 7; $i++) {
            $days[] = $start->copy()->addDays($i);
        }

        return $days;
    }

    public function sessions()
    {
        $query = $this->activity->sessions()
            ->with('activity.service')
            ->where('is_cancelled', false);

        if ($this->viewMode === 'month') {
            $query->where('starts_at_date', '<=', $this->monthEnd->toDateString())
                ->where(function ($q): void {
                    $q->whereNull('ends_at_date')
                        ->orWhere('ends_at_date', '>=', $this->monthStart->toDateString());
                });
        } else {
            $query->where('starts_at_date', '<=', $this->weekEnd->toDateString())
                ->where(function ($q): void {
                    $q->whereNull('ends_at_date')
                        ->orWhere('ends_at_date', '>=', $this->weekStart->toDateString());
                });
        }

        return $query->get();
    }

    public function sessionsForDay(int $dayOfWeekIsoIndex)
    {
        return $this->sessions()->where('day_of_week', $dayOfWeekIsoIndex)->sortBy('starts_at');
    }

    public function monthSessionsForDay(Carbon $date)
    {
        $dayIndex = $date->dayOfWeekIso - 1;
        $dateString = $date->toDateString();

        return $this->sessions()
            ->filter(function ($session) use ($dayIndex, $dateString) {
                if ((int) $session->day_of_week !== $dayIndex) {
                    return false;
                }

                if ($session->starts_at_date
                    && Carbon::parse($session->starts_at_date)->toDateString() > $dateString) {
                    return false;
                }

                if ($session->ends_at_date
                    && Carbon::parse($session->ends_at_date)->toDateString() < $dateString) {
                    return false;
                }

                return true;
            })
            ->sortBy('starts_at')
            ->values();
    }

    #[Computed]
    public function weekSummary(): array
    {
        $sessions = $this->sessions();
        $todayIndex = now()->dayOfWeekIso - 1;

        return [
            'sessions' => $sessions->count(),
            'activeDays' => $sessions->pluck('day_of_week')->unique()->count(),
            'todaySessions' => $sessions->where('day_of_week', $todayIndex)->count(),
        ];
    }

    private ?Collection $_reservationCounts = null;

    private ?Collection $_cancelledExceptions = null;

    private function periodStart(): Carbon
    {
        return $this->viewMode === 'month' ? $this->monthStart : $this->weekStart;
    }

    private function periodEnd(): Carbon
    {
        return $this->viewMode === 'month' ? $this->monthEnd : $this->weekEnd;
    }

    private function loadReservationCounts(): Collection
    {
        $sessionIds = $this->sessions()->pluck('id');

        if ($sessionIds->isEmpty()) {
            return collect();
        }

        return ApiReservation::whereIn('activity_session_id', $sessionIds)
            ->where('status', 'confirmed')
            ->whereBetween('date', [$this->periodStart()->format('Y-m-d'), $this->periodEnd()->format('Y-m-d')])
            ->selectRaw('activity_session_id, date, COUNT(*) as count')
            ->groupBy('activity_session_id', 'date')
            ->get()
            ->keyBy(fn ($item) => $item->activity_session_id.'-'.$item->date);
    }

    private function loadCancelledExceptions(): Collection
    {
        $sessionIds = $this->sessions()->pluck('id');

        if ($sessionIds->isEmpty()) {
            return collect();
        }

        return ActivitySessionException::whereIn('activity_session_id', $sessionIds)
            ->where('is_cancelled', true)
            ->whereBetween('date', [$this->periodStart()->format('Y-m-d'), $this->periodEnd()->format('Y-m-d')])
            ->get()
            ->keyBy(fn ($item) => $item->activity_session_id.'-'.$item->date);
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

    public function getReservationsCount(int $sessionId, Carbon $date): int
    {
        if ($this->_reservationCounts === null) {
            $this->_reservationCounts = $this->loadReservationCounts();
        }

        return $this->_reservationCounts->get($sessionId.'-'.$date->format('Y-m-d'))?->count ?? 0;
    }

    public function isSessionCancelled(int $sessionId, Carbon $date): bool
    {
        if ($this->_cancelledExceptions === null) {
            $this->_cancelledExceptions = $this->loadCancelledExceptions();
        }

        return $this->_cancelledExceptions->has($sessionId.'-'.$date->format('Y-m-d'));
    }

    public function openSessionDetails(int $sessionId, string $dateString): void
    {
        $this->dispatch('open-activity-session-details', sessionId: $sessionId, date: $dateString);
    }

    public function openCreateModal(?int $dayIndex = null): void
    {
        $date = null;
        if ($dayIndex !== null && $this->viewMode === 'week') {
            $date = $this->weekStart->copy()->addDays($dayIndex)->toDateString();
        }

        $this->dispatch('open-create-activity-session', dayIndex: $dayIndex, date: $date, activityId: $this->activity->id);
    }

    public function openCreateForDate(string $dateString): void
    {
        $date = Carbon::parse($dateString);
        $dayIndex = $date->dayOfWeekIso - 1;

        $this->dispatch('open-create-activity-session', dayIndex: $dayIndex, date: $date->toDateString(), activityId: $this->activity->id);
    }

    public function render()
    {
        return view('components.admin.activities.activity-session-manager');
    }
}
