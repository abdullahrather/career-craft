@php
    use App\Support\Countries;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Str;

    // "Mar 2021 – Present" in English, "03/2021 – heute" in German, as on the CV.
    $month = fn (?Carbon $date): string => $date?->translatedFormat(app()->getLocale() === 'de' ? 'm/Y' : 'M Y') ?? '';
    $period = fn (?Carbon $from, ?Carbon $to, bool $ongoing = true): string => $from === null ? $month($to) : $month($from).' – '.($to !== null ? $month($to) : ($ongoing ? __('Present') : ''));
    // Only web addresses become links: an imported entry could hold anything.
    $web = fn (string $url): bool => preg_match('~^https?://~i', $url) === 1;
    $place = implode(', ', array_filter([$profile->city, Countries::name($profile->country)]));
    $photo = $portfolio->shows('photo') && $profile->photo_path !== null;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <x-layouts.head :title="$name" />
    @if (! $portfolio->published)
        <meta name="robots" content="noindex">
    @endif
    @if ($portfolio->shows('summary') && filled($profile->summary))
        <meta name="description" content="{{ Str::limit((string) $profile->summary, 160) }}">
    @endif
</head>
<body class="portfolio-{{ $portfolio->theme }} min-h-screen bg-stone-50 text-stone-900 antialiased dark:bg-stone-950 dark:text-stone-100">
    <main class="portfolio-main mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-10">
        @if (! $portfolio->published)
            <p class="notice" role="status">{{ __('Only you can see this page until you publish it.') }} <a href="{{ route('portfolio') }}" class="link">{{ __('Portfolio settings') }}</a></p>
        @endif
        <header class="portfolio-header flex flex-col gap-5 sm:flex-row sm:items-center">
            @if ($photo)
                <img src="{{ route('portfolio.photo', ['slug' => $portfolio->slug, 'v' => substr(md5((string) $profile->photo_path), 0, 8)]) }}" alt="{{ $name }}" class="size-28 shrink-0 rounded-full object-cover">
            @endif
            <div class="min-w-0">
                <h1 class="text-3xl font-semibold wrap-break-word">{{ $name }}</h1>
                @if ($profile->headline !== '')
                    <p class="mt-1 text-lg wrap-break-word">{{ $profile->headline }}</p>
                @endif
                @if ($place !== '')
                    <p class="muted mt-1 text-sm">{{ $place }}</p>
                @endif
                <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                    @if ($portfolio->shows('email') && $profile->email !== '')
                        <a href="mailto:{{ $profile->email }}" class="link">{{ $profile->email }}</a>
                    @endif
                    @if ($portfolio->shows('phone') && $profile->phone !== '')
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $profile->phone) }}" class="link">{{ $profile->phone }}</a>
                    @endif
                    @if ($portfolio->resumeVersion !== null)
                        <a href="{{ route('portfolio.cv', ['slug' => $portfolio->slug]) }}" class="button button-small">{{ __('Download CV (PDF)') }}</a>
                    @endif
                </div>
            </div>
        </header>

        @if ($portfolio->shows('summary') && filled($profile->summary))
            <section class="card" aria-labelledby="summary">
                <h2 id="summary" class="card-title">{{ __('About me') }}</h2>
                <p class="mt-2 wrap-break-word">{!! nl2br(e($profile->summary)) !!}</p>
            </section>
        @endif

        @if ($portfolio->shows('experience') && $profile->experiences->isNotEmpty())
            <section class="card flex flex-col gap-4" aria-labelledby="experience">
                <h2 id="experience" class="card-title">{{ __('Experience') }}</h2>
                @foreach ($profile->experiences as $job)
                    <div>
                        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                            <h3 class="font-semibold wrap-break-word">{{ $job->title }}</h3>
                            <span class="muted text-sm">{{ $period($job->starts_on, $job->ends_on) }}</span>
                        </div>
                        <p class="muted text-sm wrap-break-word">{{ implode(', ', array_filter([$job->employer, $job->city])) }}</p>
                        @if (filled($job->description))
                            <p class="mt-1 text-sm wrap-break-word">{{ $job->description }}</p>
                        @endif
                        @if ($job->achievements !== [])
                            <ul class="mt-1 flex list-disc flex-col gap-1 pl-5 text-sm">
                                @foreach ($job->achievements as $achievement)
                                    <li class="wrap-break-word">{{ $achievement }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </section>
        @endif

        @if ($portfolio->shows('projects') && $profile->projects->isNotEmpty())
            <section class="card flex flex-col gap-4" aria-labelledby="projects">
                <h2 id="projects" class="card-title">{{ __('Projects') }}</h2>
                @foreach ($profile->projects as $project)
                    <div>
                        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                            <h3 class="font-semibold wrap-break-word">
                                @if ($web($project->url))
                                    <a href="{{ $project->url }}" class="link" target="_blank" rel="noopener nofollow">{{ $project->name }} ↗</a>
                                @else
                                    {{ $project->name }}
                                @endif
                            </h3>
                            <span class="muted text-sm">{{ $period($project->starts_on, $project->ends_on, ongoing: false) }}</span>
                        </div>
                        @if ($project->role !== '')
                            <p class="muted text-sm wrap-break-word">{{ $project->role }}</p>
                        @endif
                        @if (filled($project->description))
                            <p class="mt-1 text-sm wrap-break-word">{{ $project->description }}</p>
                        @endif
                        @if ($project->achievements !== [])
                            <ul class="mt-1 flex list-disc flex-col gap-1 pl-5 text-sm">
                                @foreach ($project->achievements as $achievement)
                                    <li class="wrap-break-word">{{ $achievement }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </section>
        @endif

        @if ($portfolio->shows('education') && $profile->educations->isNotEmpty())
            <section class="card flex flex-col gap-4" aria-labelledby="education">
                <h2 id="education" class="card-title">{{ __('Education') }}</h2>
                @foreach ($profile->educations as $education)
                    <div>
                        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                            <h3 class="font-semibold wrap-break-word">{{ implode(', ', array_filter([$education->degree, $education->field])) }}</h3>
                            <span class="muted text-sm">{{ $period($education->starts_on, $education->ends_on) }}</span>
                        </div>
                        <p class="muted text-sm wrap-break-word">{{ implode(', ', array_filter([$education->institution, $education->city])) }}</p>
                        @if ($education->grade !== '')
                            <p class="text-sm">{{ __('Grade: :grade', ['grade' => $education->grade]) }}</p>
                        @endif
                    </div>
                @endforeach
            </section>
        @endif

        @if ($portfolio->shows('skills') && $profile->skills->isNotEmpty())
            <section class="card" aria-labelledby="skills">
                <h2 id="skills" class="card-title">{{ __('Skills') }}</h2>
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach ($profile->skills as $skill)
                        <li class="badge">{{ $skill->name }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($portfolio->shows('languages') && $profile->languages->isNotEmpty())
            <section class="card" aria-labelledby="languages">
                <h2 id="languages" class="card-title">{{ __('Languages') }}</h2>
                <p class="mt-2 text-sm wrap-break-word">{{ $profile->languages->map(fn ($language) => $language->name.' ('.($language->level === 'native' ? __('Native speaker') : $language->level).')')->implode(', ') }}</p>
            </section>
        @endif

        @if ($portfolio->shows('certifications') && $profile->certifications->isNotEmpty())
            <section class="card" aria-labelledby="certifications">
                <h2 id="certifications" class="card-title">{{ __('Certificates') }}</h2>
                <ul class="mt-2 flex flex-col gap-1 text-sm">
                    @foreach ($profile->certifications as $certification)
                        <li class="wrap-break-word">
                            @if ($web($certification->url))
                                <a href="{{ $certification->url }}" class="link" target="_blank" rel="noopener nofollow">{{ $certification->name }}</a>
                            @else
                                {{ $certification->name }}
                            @endif
                            <span class="muted">{{ implode(' · ', array_filter([$certification->issuer, $month($certification->issued_on)])) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($portfolio->shows('links') && $profile->links->contains(fn ($link) => $web($link->url)))
            <section class="card" aria-labelledby="links">
                <h2 id="links" class="card-title">{{ __('Links') }}</h2>
                <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                    @foreach ($profile->links as $link)
                        @if ($web($link->url))
                            <li><a href="{{ $link->url }}" class="link" target="_blank" rel="noopener me">{{ $link->label !== '' ? $link->label : $link->url }} ↗</a></li>
                        @endif
                    @endforeach
                </ul>
            </section>
        @endif

        <footer class="muted pt-4 text-center text-xs">
            {{ __('Made with') }} <a href="{{ route('home') }}" class="link">CareerCraft</a>
        </footer>
    </main>
</body>
</html>
