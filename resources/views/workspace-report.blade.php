<x-layouts.app :title="__('Progress report')">
    <a href="{{ route('workspace') }}" class="link text-sm">← {{ __('Workspace') }}</a>
    <header class="mt-3 max-w-2xl">
        <h1 class="text-3xl font-semibold sm:text-4xl">{{ __('Progress report') }}</h1>
        <p class="muted mt-2">{{ __('How far each candidate of :workspace is. "Last active" counts only the days they used CareerCraft themselves.', ['workspace' => $workspace->name]) }}</p>
    </header>

    @if ($rows === [])
        <p class="muted mt-6">{{ __('No candidates yet.') }}</p>
    @else
        <div class="card mt-6 overflow-x-auto p-0">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 text-xs uppercase tracking-wide text-stone-500 dark:border-stone-800">
                    <tr>
                        <th scope="col" class="px-4 py-3">{{ __('Candidate') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('Profile') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('CVs') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('Applied') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('Interviewing') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('Offers') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('Open notes') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Last active') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200 dark:divide-stone-800">
                    @foreach ($rows as $row)
                        <tr>
                            <th scope="row" class="px-4 py-3 font-normal">
                                <span class="block font-semibold">{{ $row['user']->name }}</span>
                                <span class="muted block text-xs">{{ $row['user']->profile?->headline ?: $row['user']->email }}</span>
                            </th>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['profile'] }}%</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['resumes'] }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['applied'] }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['interviewing'] }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['offers'] }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['notes'] }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $row['active']?->translatedFormat('j M Y') ?? __('Not yet') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
