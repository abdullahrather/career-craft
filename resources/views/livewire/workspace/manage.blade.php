<div>
    @if ($workspace === null)
        <section class="card flex max-w-xl flex-col gap-4" aria-labelledby="start-workspace">
            <h2 id="start-workspace" class="card-title">{{ __('Start a workspace') }}</h2>
            <p class="muted text-sm">{{ __('For career coaches, agencies and career services: add the people you help, and work in each one\'s CVs, letters and applications.') }}</p>
            <form wire:submit="start" class="flex flex-col gap-4">
                <x-wire.input model="workspaceName" :label="__('Workspace name')" :hint="__('Such as your name or your organisation\'s')" maxlength="100" />
                <button type="submit" class="button button-primary self-start" wire:loading.attr="disabled" wire:target="start">{{ __('Start the workspace') }}</button>
            </form>
        </section>
    @else
        <h2 class="text-xl font-semibold">{{ $workspace->name }}</h2>

        <div class="mt-4 grid gap-6 lg:grid-cols-[2fr_1fr]">
            <section class="card flex flex-col gap-4" aria-labelledby="candidates">
                <h3 id="candidates" class="card-title">{{ __('Candidates') }} <span class="muted font-normal">({{ $candidates->count() }})</span></h3>
                @if ($candidates->isEmpty())
                    <p class="muted text-sm">{{ __('No candidates yet. Add the first one.') }}</p>
                @else
                    <ul class="flex flex-col divide-y divide-stone-200 dark:divide-stone-800">
                        @foreach ($candidates as $candidate)
                            <li wire:key="candidate-{{ $candidate->id }}" class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <p class="font-semibold wrap-break-word">{{ $candidate->name }}</p>
                                    <p class="muted text-sm wrap-break-word">{{ $candidate->profile?->headline ?: $candidate->email }}</p>
                                    <p class="muted mt-1 text-xs">
                                        {{ trans_choice('{0} No CVs|{1} 1 CV|[2,*] :count CVs', $candidate->resumes_count, ['count' => $candidate->resumes_count]) }}
                                        · {{ trans_choice('{0} no applications|{1} 1 application|[2,*] :count applications', $candidate->applications_count, ['count' => $candidate->applications_count]) }}
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('coaching.open', ['candidate' => $candidate->id]) }}">
                                    @csrf
                                    <button type="submit" class="button" aria-label="{{ __('Open :name\'s account', ['name' => $candidate->name]) }}">{{ __('Open') }}</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="card flex flex-col gap-4 self-start" aria-labelledby="add-candidate">
                <h3 id="add-candidate" class="card-title">{{ __('Add a candidate') }}</h3>
                <form wire:submit="add" class="flex flex-col gap-4">
                    <x-wire.input model="name" :label="__('Name')" />
                    <x-wire.input model="email" type="email" :label="__('Email')" />
                    <p class="muted text-xs">{{ __('This makes a new account the workspace looks after. It sends no emails; the person can take the account over later with "Forgot your password?".') }}</p>
                    <button type="submit" class="button button-primary self-start" wire:loading.attr="disabled" wire:target="add">{{ __('Add') }}</button>
                </form>
            </section>
        </div>
    @endif
</div>
