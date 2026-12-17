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
        <div class="flex flex-wrap items-baseline justify-between gap-3">
            <h2 class="text-xl font-semibold">{{ $workspace->name }}</h2>
            <a href="{{ route('workspace.report') }}" class="link text-sm">{{ __('Progress report') }}</a>
        </div>
        @if ($notice !== null)
            <p class="notice mt-4" role="status">{{ $notice }}</p>
        @endif

        <div class="mt-4 grid gap-6 lg:grid-cols-[2fr_1fr]">
            <section class="card flex flex-col gap-4 self-start" aria-labelledby="candidates">
                <h3 id="candidates" class="card-title">{{ __('Candidates') }} <span class="muted font-normal">({{ $candidates->count() }})</span></h3>
                @if ($candidates->isEmpty())
                    <p class="muted text-sm">{{ __('No candidates yet. Add the first one.') }}</p>
                @else
                    <ul class="flex flex-col divide-y divide-stone-200 dark:divide-stone-800">
                        @foreach ($candidates as $candidate)
                            <li wire:key="candidate-{{ $candidate->id }}" class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-avatar :name="$candidate->name" :seed="$candidate->id" />
                                    <div class="min-w-0">
                                    <p class="font-semibold wrap-break-word">{{ $candidate->name }}</p>
                                    <p class="muted text-sm wrap-break-word">{{ $candidate->profile?->headline ?: $candidate->email }}</p>
                                    <p class="muted mt-1 text-xs">
                                        {{ trans_choice('{0} No CVs|{1} 1 CV|[2,*] :count CVs', $candidate->resumes_count, ['count' => $candidate->resumes_count]) }}
                                        · {{ trans_choice('{0} no applications|{1} 1 application|[2,*] :count applications', $candidate->applications_count, ['count' => $candidate->applications_count]) }}
                                    </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <button type="button" wire:click="removeCandidate({{ $candidate->id }})" data-hold="{{ __('Take :name out of the workspace? Their account stays, but you can no longer open it.', ['name' => $candidate->name]) }}" data-hint="{{ __('Hold to confirm') }}" class="button button-danger button-small hold" aria-label="{{ __('Remove :name from the workspace', ['name' => $candidate->name]) }}">{{ __('Remove') }}</button>
                                    <form method="POST" action="{{ route('coaching.open', ['candidate' => $candidate->id]) }}">
                                        @csrf
                                        <button type="submit" class="button" aria-label="{{ __('Open :name\'s account', ['name' => $candidate->name]) }}">{{ __('Open') }}</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <div class="flex flex-col gap-6">
                <section class="card flex flex-col gap-4" aria-labelledby="add-candidate">
                    <h3 id="add-candidate" class="card-title">{{ __('Add a candidate') }}</h3>
                    <form wire:submit="add" class="flex flex-col gap-4">
                        <x-wire.input model="name" :label="__('Name')" />
                        <x-wire.input model="email" type="email" :label="__('Email')" />
                        <p class="muted text-xs">{{ __('A new address gets a new account the workspace looks after. It sends no emails; the person can take the account over later with "Forgot your password?". An address that already has an account gets an invitation, and joins once they accept it.') }}</p>
                        <button type="submit" class="button button-primary self-start" wire:loading.attr="disabled" wire:target="add">{{ __('Add') }}</button>
                    </form>
                </section>

                <section class="card flex flex-col gap-4" aria-labelledby="coaches">
                    <div>
                        <h3 id="coaches" class="card-title">{{ __('Coaches') }} <span class="muted font-normal">({{ __(':taken of :seats seats', ['taken' => $seatsTaken, 'seats' => $workspace->seats]) }})</span></h3>
                        <div class="skill-meter mt-2" role="meter" aria-label="{{ __('Seats used') }}" aria-valuemin="0" aria-valuemax="{{ $workspace->seats }}" aria-valuenow="{{ $seatsTaken }}"><span style="--fill: {{ $workspace->seats > 0 ? min(1, $seatsTaken / $workspace->seats) : 0 }}"></span></div>
                    </div>
                    <ul class="flex flex-col gap-2 text-sm">
                        @foreach ($coaches as $coach)
                            <li wire:key="coach-{{ $coach->id }}" class="flex items-center justify-between gap-3">
                                <span class="min-w-0 wrap-break-word">{{ $coach->name }} @if ($coach->pivot->role === \App\Models\Workspace::OWNER)<span class="badge">{{ __('Owner') }}</span>@endif</span>
                                @if ($owner && $coach->pivot->role === \App\Models\Workspace::COACH)
                                    <button type="button" wire:click="removeCoach({{ $coach->id }})" wire:confirm="{{ __('Remove :name as a coach?', ['name' => $coach->name]) }}" class="link text-xs">{{ __('Remove') }}</button>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if ($owner)
                        <form wire:submit="inviteCoach" class="flex flex-col gap-3">
                            <x-wire.input model="coachEmail" type="email" :label="__('Invite a colleague as a coach')" :hint="__('By email. They join once they accept.')" />
                            <button type="submit" class="button self-start" wire:loading.attr="disabled" wire:target="inviteCoach">{{ __('Invite') }}</button>
                        </form>
                    @else
                        <button type="button" wire:click="leave" wire:confirm="{{ __('Leave the workspace? You can no longer open its candidates\' accounts.') }}" class="link self-start text-sm">{{ __('Leave the workspace') }}</button>
                    @endif
                </section>

                @if ($invitations->isNotEmpty())
                    <section class="card flex flex-col gap-3" aria-labelledby="invitations">
                        <h3 id="invitations" class="card-title">{{ __('Waiting for an answer') }}</h3>
                        <ul class="flex flex-col gap-2 text-sm">
                            @foreach ($invitations as $invitation)
                                <li wire:key="invitation-{{ $invitation->id }}" class="flex items-center justify-between gap-3">
                                    <span class="min-w-0 wrap-break-word">{{ $invitation->email }} <span class="muted">· {{ $invitation->role === \App\Models\Workspace::COACH ? __('Coach') : __('Candidate') }}</span></span>
                                    <button type="button" wire:click="withdraw({{ $invitation->id }})" class="link text-xs" aria-label="{{ __('Withdraw the invitation to :email', ['email' => $invitation->email]) }}">{{ __('Withdraw') }}</button>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        </div>
    @endif
</div>
