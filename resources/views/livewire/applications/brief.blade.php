<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold wrap-break-word">{{ $application->company !== '' ? $application->company : __('Company brief') }}</h1>
            <p class="mt-1 wrap-break-word">{{ $application->title }}@if ($application->location !== '') · {{ $application->location }}@endif</p>
            <p class="muted mt-1 text-sm">{{ __('Built from the job post and what you recorded for this application. CareerCraft doesn\'t search the web, so look at the company\'s own website too.') }}</p>
        </div>
        <button type="button" x-on:click="window.print()" class="button print:hidden">{{ __('Print') }}</button>
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <section class="card flex flex-col gap-2" aria-labelledby="brief-interview">
            <h2 id="brief-interview" class="card-title">{{ __('Next interview') }}</h2>
            @if ($interview !== null)
                <p class="text-sm font-semibold">{{ $interview->starts_at->translatedFormat('l, j M Y, H:i') }} <span class="muted font-normal">· {{ __(':minutes minutes', ['minutes' => $interview->minutes]) }}</span></p>
                @if ($interview->location !== '')
                    <p class="text-sm wrap-break-word">{{ $interview->location }}</p>
                @endif
            @else
                <p class="muted text-sm">{{ __('No interview coming up. Add one on the application\'s page.') }}</p>
            @endif
        </section>

        <section class="card flex flex-col gap-2" aria-labelledby="brief-people">
            <h2 id="brief-people" class="card-title">{{ __('People') }}</h2>
            @if ($contacts->isNotEmpty())
                <ul class="flex flex-col gap-1 text-sm">
                    @foreach ($contacts as $contact)
                        <li class="wrap-break-word"><span class="font-semibold">{{ $contact->name }}</span>@if ($contact->role !== '') · {{ $contact->role }}@endif</li>
                    @endforeach
                </ul>
            @else
                <p class="muted text-sm">{{ __('No contacts recorded. Add the people you will meet on the application\'s page.') }}</p>
            @endif
        </section>
    </div>

    <section class="card flex flex-col gap-4" aria-labelledby="brief-post" @if ($application->brief_status === 'writing') wire:poll.5s @endif>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="brief-post" class="card-title">{{ __('From the job post') }}</h2>
                <p class="muted mt-1 text-sm">{{ __('Written by the AI from the job post only. Check it against the post.') }}</p>
            </div>
            @if ($analysed && $application->brief_status !== 'writing')
                <button type="button" wire:click="writeBrief" wire:loading.attr="disabled" wire:target="writeBrief" class="button button-small print:hidden">{{ $application->brief_status === null ? __('Write the brief') : __('Write again') }}</button>
            @endif
        </div>
        @error('brief')
            <p class="field-error text-sm" role="alert">{{ $message }}</p>
        @enderror

        @if (! $analysed)
            <p class="text-sm">{{ __('This application has no analysed job post, so there is nothing to write the brief from.') }}</p>
        @elseif ($application->brief_status === 'writing')
            <p class="flex items-center gap-2 text-sm" role="status">
                <span class="size-4 shrink-0 animate-spin rounded-full border-2 border-brand-600 border-t-transparent" aria-hidden="true"></span>
                {{ __('Writing the brief…') }}
            </p>
        @elseif ($application->brief_status === 'failed')
            <p class="field-error text-sm" role="alert">{{ __('The AI could not write the brief. Try again in a moment.') }}</p>
        @endif
        @if ($analysed && $application->brief_status !== 'writing' && $application->brief !== null)
            <div class="flex flex-col gap-4 text-sm">
                @if ($application->brief['company'] !== '')
                    <div>
                        <h3 class="font-semibold">{{ __('What the company does') }}</h3>
                        <p class="mt-1 wrap-break-word">{{ $application->brief['company'] }}</p>
                    </div>
                @endif
                @if ($application->brief['role'] !== '')
                    <div>
                        <h3 class="font-semibold">{{ __('The role') }}</h3>
                        <p class="mt-1 wrap-break-word">{{ $application->brief['role'] }}</p>
                    </div>
                @endif
                @if ($application->brief['looking_for'] !== [])
                    <div>
                        <h3 class="font-semibold">{{ __('What they look for') }}</h3>
                        <ul class="mt-1 flex list-disc flex-col gap-1 pl-5">
                            @foreach ($application->brief['looking_for'] as $item)
                                <li class="wrap-break-word">{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if ($application->brief['questions'] !== [])
                    <div>
                        <h3 class="font-semibold">{{ __('Questions to ask them') }}</h3>
                        <ul class="mt-1 flex list-disc flex-col gap-1 pl-5">
                            @foreach ($application->brief['questions'] as $item)
                                <li class="wrap-break-word">{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif
    </section>

    @if ($required !== [])
        <section class="card flex flex-col gap-3 text-sm" aria-labelledby="brief-skills">
            <h2 id="brief-skills" class="card-title">{{ __('The skills they require') }}</h2>
            <p class="muted">{{ __('Looked up in your profile, as in the match score.') }}</p>
            @php
                $have = array_values(array_filter($required, fn (array $item): bool => $item['where'] !== null));
                $missing = array_values(array_filter($required, fn (array $item): bool => $item['where'] === null));
            @endphp
            @if ($have !== [])
                <p class="wrap-break-word"><span class="font-semibold">{{ __('Have an example ready for:') }}</span> {{ implode(', ', array_column($have, 'skill')) }}</p>
            @endif
            @if ($missing !== [])
                <p class="wrap-break-word"><span class="font-semibold">{{ __('Not in your profile, so prepare an honest answer:') }}</span> {{ implode(', ', array_column($missing, 'skill')) }}</p>
            @endif
        </section>
    @endif
</div>
