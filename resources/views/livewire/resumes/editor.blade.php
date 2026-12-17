@php
    use App\Models\Resume;

    $sectionNames = [
        'summary' => __('Summary'),
        'experiences' => __('Work experience'),
        'educations' => __('Education'),
        'skills' => __('Skills'),
        'languages' => __('Languages'),
        'projects' => __('Projects'),
        'certifications' => __('Certificates'),
    ];
    $fontNames = Resume::FONT_NAMES;
    $accentNames = [
        '#1f2937' => __('Ink'),
        '#0f766e' => __('Teal'),
        '#1e3a8a' => __('Navy'),
        '#881337' => __('Burgundy'),
        '#166534' => __('Green'),
        '#6b21a8' => __('Purple'),
        '#9a3412' => __('Rust'),
    ];
    $choice = 'flex cursor-pointer items-center gap-2 rounded-xl border border-stone-300 px-3 py-2 text-sm font-normal has-checked:border-brand-600 has-checked:bg-brand-50 dark:border-stone-700 dark:has-checked:bg-brand-950';
@endphp

<div>
    <h1 class="text-3xl font-semibold sm:text-4xl">{{ $name }}</h1>

    {{-- minmax(0, 1fr): the A4 frame is wider than the column and would stretch it instead of being scaled. --}}
    <div class="mt-6 grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[22rem_minmax(0,1fr)]">
        <div class="flex flex-col gap-6">
            <section class="card flex flex-col gap-4" aria-labelledby="cv-basics">
                <h2 id="cv-basics" class="card-title">{{ __('Basics') }}</h2>
                <label class="field" for="cv-name">
                    <span>{{ __('Name') }}</span>
                    {{-- In Livewire 4, .blur alone only syncs in the browser; .live sends it. --}}
                    <input id="cv-name" type="text" wire:model.live.blur="name" maxlength="120" required>
                </label>
                <fieldset class="field">
                    <legend class="mb-1.5">{{ __('Language of the headings and dates') }}</legend>
                    <div class="flex gap-2">
                        @foreach (['en' => 'English', 'de' => 'Deutsch'] as $code => $label)
                            <label class="{{ $choice }}"><input type="radio" wire:model.live="language" value="{{ $code }}"> {{ $label }}</label>
                        @endforeach
                    </div>
                </fieldset>
            </section>

            <section class="card flex flex-col gap-3" aria-labelledby="cv-template">
                <h2 id="cv-template" class="card-title">{{ __('Template') }}</h2>
                <p class="muted text-sm">{{ __('A new template also brings the section order that suits it. You can change it again below.') }}</p>
                @foreach (Resume::templateGroups() as $group => $options)
                    <p class="muted mt-1 text-xs font-semibold tracking-wide uppercase">{{ $group }}</p>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ($options as $key => $option)
                            <label class="template-card">
                                <input type="radio" wire:model.live="template" value="{{ $key }}" class="sr-only">
                                <span class="template-thumb">@include('resumes.thumbnail', ['key' => $key])</span>
                                <span class="block font-semibold">{{ $option['name'] }}</span>
                                <span class="muted block text-xs">{{ $option['description'] }}</span>
                                @if (in_array($key, \App\Models\Resume::TWO_COLUMN, true))<span class="block text-xs text-amber-700 dark:text-amber-400">{{ __('Two columns: best sent straight to a person. Job portals can mix up the columns.') }}</span>@endif
                            </label>
                        @endforeach
                    </div>
                @endforeach
            </section>

            <section class="card flex flex-col gap-4" aria-labelledby="cv-look">
                <h2 id="cv-look" class="card-title">{{ __('Look') }}</h2>
                <label class="field" for="cv-font">
                    <span>{{ __('Font') }}</span>
                    <select id="cv-font" wire:model.live="font">
                        @foreach ($fontNames as $alias => $label)
                            <option value="{{ $alias }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <fieldset class="field">
                    <legend class="mb-1.5">{{ __('Colour') }}</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($accentNames as $hex => $label)
                            <label class="cursor-pointer" title="{{ $label }}">
                                <input type="radio" wire:model.live="accent" value="{{ $hex }}" class="peer sr-only" aria-label="{{ $label }}">
                                <span class="block size-8 rounded-full ring-2 ring-transparent ring-offset-2 peer-checked:ring-stone-900 peer-focus-visible:ring-brand-600 dark:ring-offset-stone-900 dark:peer-checked:ring-white" style="background: {{ $hex }}"></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <fieldset class="field">
                    <legend class="mb-1.5">{{ __('Length') }}</legend>
                    <div class="flex flex-wrap gap-2">
                        <label class="{{ $choice }}"><input type="radio" wire:model.live="pages" value="1"> {{ __('One page') }}</label>
                        <label class="{{ $choice }}"><input type="radio" wire:model.live="pages" value="2"> {{ __('Two pages') }}</label>
                        <label class="{{ $choice }}"><input type="radio" wire:model.live="pages" value="0"> {{ __('No limit') }}</label>
                    </div>
                    <span class="field-hint">{{ __('Choosing a length sets a text size and spacing that suit it. When the CV runs longer, the preview offers to fit it.') }}</span>
                    @error('fit')
                        <span class="field-error" role="alert">{{ $message }}</span>
                    @enderror
                    @if ($fitted !== null)
                        <span class="text-sm text-brand-800 dark:text-brand-300" role="status">✓ {{ $fitted }}</span>
                    @endif
                </fieldset>
                <label class="field" for="cv-size">
                    <span>{{ __('Text size') }}</span>
                    <select id="cv-size" wire:model.live="size">
                        @foreach (\App\Models\Resume::SIZES as $tenths)
                            <option value="{{ $tenths }}">{{ __(':size pt', ['size' => \App\Livewire\Resumes\Editor::points($tenths)]) }}</option>
                        @endforeach
                    </select>
                </label>
                <fieldset class="field">
                    <legend class="mb-1.5">{{ __('Spacing') }}</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (\App\Livewire\Resumes\Editor::spacingNames() as $value => $label)
                            <label class="{{ $choice }}"><input type="radio" wire:model.live="spacing" value="{{ $value }}"> {{ $label }}</label>
                        @endforeach
                    </div>
                </fieldset>
            </section>

            <section class="card" aria-labelledby="cv-sections">
                <h2 id="cv-sections" class="card-title">{{ __('Sections') }}</h2>
                <p class="muted mt-1 text-sm">{{ __('Choose what to show and in which order. Empty sections are left out by themselves.') }}</p>
                <ul class="mt-4 flex flex-col gap-2">
                    @foreach ($sections as $section)
                        <li wire:key="section-{{ $section }}" class="flex items-center justify-between gap-2 rounded-xl border border-stone-200 px-3 py-2 dark:border-stone-800">
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" wire:click="toggle('{{ $section }}')" @checked(! in_array($section, $hidden, true)) class="rounded border-stone-300">
                                {{ $sectionNames[$section] }}
                            </label>
                            <span class="flex gap-1">
                                <button type="button" wire:click="move('{{ $section }}', -1)" class="button button-small" @disabled($loop->first) aria-label="{{ __('Move :name up', ['name' => $sectionNames[$section]]) }}">↑</button>
                                <button type="button" wire:click="move('{{ $section }}', 1)" class="button button-small" @disabled($loop->last) aria-label="{{ __('Move :name down', ['name' => $sectionNames[$section]]) }}">↓</button>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="card flex flex-col gap-3" aria-labelledby="cv-extras">
                <h2 id="cv-extras" class="card-title">{{ __('Extras') }}</h2>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:click="toggle('links')" @checked(! in_array('links', $hidden, true)) class="rounded border-stone-300">
                    {{ __('Show my links at the top, next to my email') }}
                </label>
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" wire:model.live="photo" class="mt-0.5 rounded border-stone-300" @disabled(! $hasPhoto)>
                    <span>
                        {{ __('Show my photo') }}
                        @unless ($hasPhoto)
                            <span class="muted block"><a href="{{ route('profile') }}#photo" class="link">{{ __('Add a photo to your profile first.') }}</a></span>
                        @endunless
                    </span>
                </label>
                {{-- Signing a CV is a German custom, so only the Lebenslauf has the line. --}}
                @if ($template === 'lebenslauf')
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model.live="signature" class="rounded border-stone-300">
                        {{ __('Add a place, date and signature line at the end') }}
                    </label>
                @endif
            </section>

            {{-- Errors for the settings above; the version error shows in its own card. --}}
            @php($settingErrors = array_values(array_diff($errors->keys(), ['version'])))
            @if ($settingErrors !== [])
                <p class="alert" role="alert">{{ $errors->first($settingErrors[0]) }}</p>
            @endif

            <section class="card" aria-labelledby="cv-versions">
                <h2 id="cv-versions" class="card-title">{{ __('Versions') }}</h2>
                <p class="muted mt-1 text-sm">{{ __('Save a version to download it as PDF and Word. Each one is kept as it was, so you always know what you sent.') }}</p>
                <button type="button" wire:click="saveVersion" wire:loading.attr="disabled" wire:target="saveVersion" class="button button-primary mt-4">
                    <span wire:loading.remove wire:target="saveVersion">{{ __('Save a version') }}</span>
                    <span wire:loading wire:target="saveVersion">{{ __('Making the PDF…') }}</span>
                </button>
                @error('version')
                    <p class="alert mt-3" role="alert">{{ $message }}</p>
                @enderror

                @if ($versions->isNotEmpty())
                    <ol class="mt-4 flex flex-col gap-3">
                        @foreach ($versions as $version)
                            <li wire:key="version-{{ $version->id }}" class="rounded-xl border border-stone-200 p-3 text-sm dark:border-stone-800">
                                <p class="font-semibold">{{ __('Version :number', ['number' => $version->number]) }}</p>
                                <p class="muted text-xs">
                                    {{ $version->created_at->translatedFormat('j M Y, H:i') }} ·
                                    {{ \App\Models\Resume::templateOptions()[$version->template]['name'] ?? $version->template }} ·
                                    {{ $version->language === 'de' ? 'Deutsch' : 'English' }} ·
                                    {{ trans_choice('{1} 1 page|[2,*] :count pages', $version->pages) }}
                                </p>
                                @if ($version->missing === [])
                                    <p class="mt-2 text-brand-800 dark:text-brand-300">✓ {{ __('All :count checked items read back as text.', ['count' => $version->checked]) }}</p>
                                @else
                                    <p class="mt-2 text-amber-800 dark:text-amber-300">{{ __(':missing of :count items did not read back as text: :items', ['missing' => count($version->missing), 'count' => $version->checked, 'items' => implode(', ', $version->missing)]) }}</p>
                                @endif
                                @php($result = $results[$version->id] ?? null)
                                <p class="mt-2">
                                    @if ($result === null)
                                        <span class="muted">{{ __('Not recorded as sent yet.') }}</span>
                                    @else
                                        {{ trans_choice('{1} Sent with 1 application|[2,*] Sent with :count applications', $result['applied']) }}
                                        · {{ trans_choice('{0} no replies|{1} 1 reply|[2,*] :count replies', $result['responses']) }}
                                        · {{ trans_choice('{0} no interviews|{1} 1 interview|[2,*] :count interviews', $result['interviews']) }}
                                    @endif
                                </p>
                                <p class="mt-2 flex flex-wrap gap-2">
                                    <a href="{{ route('resume-versions.download', ['id' => $version->id, 'format' => 'pdf']) }}" class="button button-small">PDF</a>
                                    <a href="{{ route('resume-versions.download', ['id' => $version->id, 'format' => 'docx']) }}" class="button button-small">Word</a>
                                    @if (! $loop->last)
                                        <a href="{{ route('resumes.compare', ['a' => $versions[$loop->index + 1]->id, 'b' => $version->id]) }}" class="button button-small">{{ __('Compare with the one before') }}</a>
                                    @endif
                                </p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <livewire:resumes.share-links :resume-id="$resume->id" />
        </div>

        {{-- Livewire leaves the preview alone: Alpine draws the pages and draws them again after each save. --}}
        <section class="lg:sticky lg:top-6" aria-labelledby="cv-preview" wire:ignore x-data="cvPreview(@js(route('resumes.preview', ['id' => $resume->id])), @js(__('Page :page of :pages')))" @resume-saved.window="draw()">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <h2 id="cv-preview" class="card-title">{{ __('Preview') }}</h2>
                <p class="text-sm" role="status" x-show="pages" style="display: none">
                    {{-- A target of 0 means no limit, so the CV is never too long. --}}
                    <span class="badge" :class="target && pages > target ? 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200' : 'badge-brand'"
                        x-text="pages === 1 ? @js(__('1 page')) : @js(__(':count pages')).replace(':count', pages)"></span>
                    <span x-show="target && pages > target" class="muted ml-2">{{ __('Longer than you chose.') }}</span>
                    <span x-show="loading" class="muted ml-2">{{ __('Updating…') }}</span>
                </p>
                <button type="button" x-show="target && pages > target && !loading" style="display: none" wire:click="fit" wire:loading.attr="disabled" wire:target="fit" class="button button-small">
                    <span wire:loading.remove wire:target="fit" x-text="target === 1 ? @js(__('Fit to 1 page')) : @js(__('Fit to 2 pages'))"></span>
                    <span wire:loading wire:target="fit">{{ __('Fitting…') }}</span>
                </button>
            </div>
            <p class="alert mb-3" role="alert" x-show="error" x-text="error" style="display: none"></p>
            <div class="rounded-2xl border border-stone-200 bg-stone-200 p-3 shadow-sm dark:border-stone-800 dark:bg-stone-800" :class="loading && 'opacity-70'" role="group" aria-label="{{ __('Preview of :name', ['name' => $resume->name]) }}">
                <div x-ref="pages" class="flex min-w-0 flex-col gap-3"></div>
                <p x-show="pages === null && !error" class="muted py-24 text-center text-sm">{{ __('Making the preview…') }}</p>
            </div>
        </section>
    </div>
</div>
