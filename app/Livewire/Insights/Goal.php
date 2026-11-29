<?php

declare(strict_types=1);

namespace App\Livewire\Insights;

use App\Insights\SearchStats;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/** A weekly goal for applications sent, how this week is going, and the streak of weeks that reached it. */
final class Goal extends Component
{
    /** As typed; empty means no goal. */
    public string $goal = '';

    public function mount(): void
    {
        $this->goal = (string) $this->user()->weekly_goal;
    }

    public function save(): void
    {
        $this->goal = trim($this->goal);
        $this->validate(['goal' => ['nullable', 'integer', 'min:1', 'max:50']], [], ['goal' => __('Applications a week')]);

        $this->user()->forceFill(['weekly_goal' => $this->goal === '' ? null : (int) $this->goal])->save();
        session()->flash('goal-saved', $this->goal === '' ? __('Goal removed.') : __('Goal saved.'));
    }

    public function render(): View
    {
        $user = $this->user();
        $stats = SearchStats::for($user);

        return view('livewire.insights.goal', [
            'target' => $user->weekly_goal,
            'thisWeek' => $stats->thisWeek(),
            'streaks' => $user->weekly_goal !== null ? $stats->streaks($user->weekly_goal) : null,
        ]);
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
