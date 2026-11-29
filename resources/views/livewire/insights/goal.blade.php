<section class="card" aria-labelledby="insights-goal">
    <h2 id="insights-goal" class="card-title">{{ __('Weekly goal') }}</h2>

    @if ($target !== null)
        <p class="mt-3">
            <span class="text-2xl font-semibold">{{ __(':count of :total', ['count' => $thisWeek, 'total' => $target]) }}</span>
            {{ __('applications this week') }}
            <span class="muted text-sm">· {{ $thisWeek >= $target ? __('Goal reached.') : trans_choice('{1} 1 more to go.|[2,*] :count more to go.', $target - $thisWeek) }}</span>
        </p>
        <div class="mt-2 h-2 overflow-hidden rounded-full bg-stone-200 dark:bg-stone-800" role="progressbar" aria-label="{{ __('This week') }}" aria-valuemin="0" aria-valuemax="{{ $target }}" aria-valuenow="{{ min($thisWeek, $target) }}">
            <div class="h-full rounded-full bg-brand-600 dark:bg-brand-400" style="width: {{ round(min($thisWeek, $target) * 100 / $target, 2) }}%"></div>
        </div>
        <dl class="mt-4 flex flex-wrap gap-x-8 gap-y-2 text-sm">
            <div>
                <dt class="muted">{{ __('Current streak') }}</dt>
                <dd class="text-lg font-semibold">{{ trans_choice('{0} No weeks yet|{1} 1 week|[2,*] :count weeks', $streaks['current']) }}</dd>
            </div>
            <div>
                <dt class="muted">{{ __('Best streak') }}</dt>
                <dd class="text-lg font-semibold">{{ trans_choice('{0} No weeks yet|{1} 1 week|[2,*] :count weeks', $streaks['best']) }}</dd>
            </div>
        </dl>
        <p class="muted mt-2 text-sm">{{ __('A streak counts weeks in a row, Monday to Sunday, that reached the goal. This week joins it once it does.') }}</p>
    @else
        <p class="muted mt-1 text-sm">{{ __('Set how many applications you want to send each week, to see how the week is going and keep a streak.') }}</p>
    @endif

    <form wire:submit="save" class="mt-4 flex flex-wrap items-end gap-3">
        <label class="field" for="goal">
            <span>{{ __('Applications a week') }}</span>
            <input id="goal" type="number" inputmode="numeric" min="1" max="50" wire:model="goal" class="w-28" aria-describedby="goal-hint">
        </label>
        <button type="submit" class="button">{{ __('Save') }}</button>
        <span id="goal-hint" class="field-hint basis-full">{{ __('From 1 to 50. Leave it empty for no goal.') }}</span>
        @error('goal')
            <span class="field-error basis-full" role="alert">{{ $message }}</span>
        @enderror
        @if (session('goal-saved'))
            <span class="basis-full text-sm" role="status">{{ session('goal-saved') }}</span>
        @endif
    </form>
</section>
