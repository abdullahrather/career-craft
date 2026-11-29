@php
    $rate = fn (int $count, int $of): int => $of > 0 ? (int) round($count * 100 / $of) : 0;
    $applied = $stats->applied();
@endphp

<x-layouts.app :title="__('Insights')">
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-3xl font-semibold">{{ __('Insights') }}</h1>
            <p class="muted mt-1 text-sm">{{ __('How your search is going, from the applications you sent: those with an applied date on your board.') }}</p>
        </div>

        <livewire:insights.goal />

        @if ($applied === 0)
            <section class="card">
                <p>{{ __('No applications sent yet. Once you move one to Applied on your board, it shows here.') }}</p>
                <a href="{{ route('applications') }}" class="button mt-4">{{ __('Applications') }}</a>
            </section>
        @else
            @php($suggestions = $stats->suggestions()->all())
            <section class="card" aria-labelledby="insights-working">
                <h2 id="insights-working" class="card-title">{{ __('What\'s working') }}</h2>
                @if ($suggestions === [])
                    <p class="muted mt-1 text-sm">{{ __('No clear pattern yet. A suggestion appears when two groups of applications, such as short and long letters, each have at least :count and one gets clearly more replies.', ['count' => \App\Insights\SearchStats::ENOUGH]) }}</p>
                @else
                    <ul class="mt-3 flex flex-col gap-3">
                        @foreach ($suggestions as $suggestion)
                            <li class="flex gap-3">
                                <span class="mt-2 size-1.5 shrink-0 rounded-full bg-brand-600 dark:bg-brand-400" aria-hidden="true"></span>
                                <span><span class="font-semibold">{{ $suggestion['text'] }}</span> <span class="muted block text-sm">{{ $suggestion['detail'] }}</span></span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="muted mt-3 text-sm">{{ __('From your own applications. A pattern isn\'t proof: the jobs differ in other ways too.') }}</p>
                @endif
            </section>

            @php($totals = $stats->totals())
            @php($reply = $stats->daysToFirstReply())
            <section aria-labelledby="insights-rates">
                <h2 id="insights-rates" class="sr-only">{{ __('Rates') }}</h2>
                <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="card">
                        <dt class="muted text-sm">{{ __('Applications sent') }}</dt>
                        <dd class="mt-1 text-3xl font-semibold">{{ $applied }}</dd>
                    </div>
                    @foreach (['responses' => __('Replies'), 'interviews' => __('Interviews'), 'offers' => __('Offers')] as $key => $label)
                        <div class="card">
                            <dt class="muted text-sm">{{ $label }}</dt>
                            <dd class="mt-1"><span class="text-3xl font-semibold">{{ $rate($totals[$key], $applied) }}%</span> <span class="muted text-sm">{{ __(':count of :total', ['count' => $totals[$key], 'total' => $applied]) }}</span></dd>
                        </div>
                    @endforeach
                    <div class="card">
                        <dt class="muted text-sm">{{ __('Time to first reply') }}</dt>
                        @if ($reply === null)
                            <dd class="mt-1 text-sm">{{ __('No email back yet') }}</dd>
                        @else
                            <dd class="mt-1"><span class="text-3xl font-semibold">{{ trans_choice('{0} same day|{1} 1 day|[2,*] :count days', $reply['days']) }}</span> <span class="muted block text-sm">{{ trans_choice('{1} from 1 reply|[2,*] median of :count replies', $reply['from']) }}</span></dd>
                        @endif
                    </div>
                </dl>
                <p class="muted mt-3 text-sm">
                    {{ __('A reply is an email back, or a move to Interviewing, Offer or Rejected. An interview counts even if a rejection came after it.') }}
                    @if ($applied < 10)
                        {{ __('With few applications, one more reply changes a rate a lot.') }}
                    @endif
                </p>
            </section>

            @php($weeks = $stats->weeks())
            @php($most = max(1, max(array_column($weeks, 'applied'))))
            <section class="card" aria-labelledby="insights-weeks">
                <h2 id="insights-weeks" class="card-title">{{ __('Applications per week') }}</h2>
                <p class="muted mt-1 text-sm">{{ __('The last :count weeks, from Monday to Sunday.', ['count' => count($weeks)]) }}</p>
                <div class="mt-4 flex gap-2">
                    <span class="muted w-6 shrink-0 text-right text-xs" aria-hidden="true">{{ $most }}</span>
                    <ol class="flex h-40 flex-1 items-end gap-0.5 border-b border-stone-300 dark:border-stone-700">
                        @foreach ($weeks as $week)
                            @php($text = trans_choice('{0} Week of :date: no applications|{1} Week of :date: 1 application|[2,*] Week of :date: :count applications', $week['applied'], ['date' => $week['week']->translatedFormat('j M')]))
                            <li class="group relative flex h-full flex-1 items-end justify-center outline-none" tabindex="0" aria-label="{{ $text }}">
                                <span class="block w-full max-w-8 rounded-t-[4px] bg-brand-600 group-hover:bg-brand-700 dark:bg-brand-400 dark:group-hover:bg-brand-300" style="height: {{ round($week['applied'] * 100 / $most, 2) }}%" aria-hidden="true"></span>
                                <span class="pointer-events-none absolute bottom-full z-10 mb-1 hidden {{ $loop->index < 3 ? 'left-0' : ($loop->remaining < 3 ? 'right-0' : 'left-1/2 -translate-x-1/2') }} whitespace-nowrap rounded-lg bg-stone-900 px-2 py-1 text-xs text-white shadow group-hover:block group-focus-visible:block dark:bg-stone-100 dark:text-stone-900" aria-hidden="true">{{ $text }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
                <div class="muted mt-1 flex justify-between pl-8 text-xs" aria-hidden="true">
                    <span>{{ $weeks[0]['week']->translatedFormat('j M') }}</span>
                    <span>{{ __('This week') }}</span>
                </div>
            </section>

            @php($cvs = $stats->cvVersions())
            <section class="card min-w-0" aria-labelledby="insights-cvs">
                <h2 id="insights-cvs" class="card-title">{{ __('CV versions') }}</h2>
                <p class="muted mt-1 text-sm">{{ __('How the applications went for each CV version you recorded as sent. Versions sent at least :count times are ranked by reply rate; with fewer, the rate says little yet.', ['count' => \App\Insights\SearchStats::ENOUGH]) }}</p>
                @if ($cvs === [])
                    <p class="mt-3 text-sm">{{ __('No CV recorded yet. On an application\'s page, record the CV version you sent, and it is compared here.') }}</p>
                @else
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="muted text-left text-xs">
                                    <th scope="col" class="py-2 pr-3 font-medium">{{ __('CV version') }}</th>
                                    <th scope="col" class="px-2 py-2 text-right font-medium">{{ __('Sent') }}</th>
                                    <th scope="col" class="px-2 py-2 text-right font-medium">{{ __('Replies') }}</th>
                                    <th scope="col" class="px-2 py-2 text-right font-medium">{{ __('Interviews') }}</th>
                                    <th scope="col" class="py-2 pl-2 text-right font-medium">{{ __('Offers') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($cvs as $row)
                                    <tr class="border-t border-stone-200 dark:border-stone-800">
                                        <th scope="row" class="max-w-72 py-2 pr-3 text-left font-normal break-words">
                                            {{ $row['label'] }}
                                            @if ($row['best'])
                                                <span class="badge badge-brand ml-1">{{ __('Best so far') }}</span>
                                            @elseif (! $row['ranked'])
                                                <span class="muted block text-xs">{{ __('Too few to rank') }}</span>
                                            @endif
                                        </th>
                                        <td class="px-2 py-2 text-right tabular-nums">{{ $row['applied'] }}</td>
                                        @foreach (['responses', 'interviews', 'offers'] as $key)
                                            <td class="px-2 py-2 text-right whitespace-nowrap tabular-nums last:pr-0">{{ $row[$key] }} <span class="muted text-xs">{{ $rate($row[$key], $row['applied']) }}%</span></td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @php($best = $cvs[0]['best'] ? $cvs[0] : null)
                    @php($others = $best !== null && $best['version'] !== null ? array_filter(array_slice($cvs, 1), fn (array $row): bool => $row['ranked'] && $row['version'] !== null) : [])
                    @if ($others !== [])
                        <h3 class="mt-4 text-sm font-semibold">{{ __('What changed') }}</h3>
                        <ul class="mt-2 flex flex-col gap-1 text-sm">
                            @foreach ($others as $row)
                                <li><a href="{{ route('resumes.compare', ['a' => $row['version'], 'b' => $best['version']]) }}" class="link">{{ __('Compare :best with :other', ['best' => $best['label'], 'other' => $row['label']]) }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </section>

            @php($names = ['source' => __('By where you found the job'), 'role' => __('By job title'), 'tone' => __('By letter tone')])
            @php($columns = ['source' => __('Found on'), 'role' => __('Job title'), 'tone' => __('Tone')])
            <div class="grid gap-6 xl:grid-cols-2">
                @foreach ($stats->funnels() as $dimension => $rows)
                    <section class="card min-w-0" aria-labelledby="funnel-{{ $dimension }}">
                        <h2 id="funnel-{{ $dimension }}" class="card-title">{{ $names[$dimension] }}</h2>
                        <div class="mt-3 overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="muted text-left text-xs">
                                        <th scope="col" class="py-2 pr-3 font-medium">{{ $columns[$dimension] }}</th>
                                        <th scope="col" class="px-2 py-2 text-right font-medium">{{ __('Sent') }}</th>
                                        <th scope="col" class="px-2 py-2 text-right font-medium">{{ __('Replies') }}</th>
                                        <th scope="col" class="px-2 py-2 text-right font-medium">{{ __('Interviews') }}</th>
                                        <th scope="col" class="py-2 pl-2 text-right font-medium">{{ __('Offers') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $row)
                                        <tr class="border-t border-stone-200 dark:border-stone-800">
                                            <th scope="row" class="max-w-56 py-2 pr-3 text-left font-normal break-words">{{ $row['label'] }}</th>
                                            <td class="px-2 py-2 text-right tabular-nums">{{ $row['applied'] }}</td>
                                            @foreach (['responses', 'interviews', 'offers'] as $key)
                                                <td class="px-2 py-2 text-right whitespace-nowrap tabular-nums last:pr-0">{{ $row[$key] }} <span class="muted text-xs">{{ $rate($row[$key], $row['applied']) }}%</span></td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
