<?php

declare(strict_types=1);

namespace App\Livewire\Portfolio;

use App\Models\Portfolio;
use App\Models\ResumeVersion;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Where a person sets up their public portfolio page: its address, whether it's
 * published, which sections it shows and which saved CV visitors can download.
 */
final class Editor extends Component
{
    public string $slug = '';

    public bool $published = false;

    /** @var list<string> */
    public array $shown = [];

    public string $cvVersion = '';

    public string $theme = Portfolio::THEMES[0];

    public function mount(): void
    {
        $portfolio = $this->user()->portfolio;
        $this->slug = $portfolio !== null ? $portfolio->slug : self::freeSlug($this->user()->name);
        $this->published = $portfolio !== null && $portfolio->published;
        $hidden = $portfolio !== null ? $portfolio->hidden_sections : Portfolio::HIDDEN_AT_FIRST;
        $this->shown = array_values(array_diff(Portfolio::SECTIONS, $hidden));
        $this->cvVersion = (string) $portfolio?->resume_version_id;
        $this->theme = $portfolio !== null ? $portfolio->theme : Portfolio::THEMES[0];
    }

    public function save(): void
    {
        $user = $this->user();
        $this->slug = Str::lower(trim($this->slug));
        $this->validate([
            'slug' => ['required', 'string', 'min:3', 'max:40', 'regex:'.Portfolio::SLUG_PATTERN, Rule::unique('portfolios', 'slug')->ignore($user->id, 'user_id')],
            'shown' => ['array'],
            'shown.*' => [Rule::in(Portfolio::SECTIONS)],
            'theme' => ['required', Rule::in(Portfolio::THEMES)],
            'cvVersion' => ['nullable', Rule::in($this->versions()->get()->map(fn (ResumeVersion $version): string => (string) $version->id)->all())],
        ], [
            'slug.regex' => __('Use lowercase letters, digits and single hyphens between words, such as jonas-keller.'),
            'slug.unique' => __('This address is taken. Try another one.'),
        ], ['slug' => __('Address'), 'cvVersion' => __('CV to download')]);

        $user->portfolio()->updateOrCreate([], [
            'slug' => $this->slug,
            'published' => $this->published,
            'hidden_sections' => array_values(array_diff(Portfolio::SECTIONS, $this->shown)),
            'resume_version_id' => $this->cvVersion !== '' ? (int) $this->cvVersion : null,
            'theme' => $this->theme,
        ]);
        session()->flash('saved', $this->published ? __('Saved. Your page is public.') : __('Saved. Your page is not public.'));
    }

    public function render(): View
    {
        $portfolio = $this->user()->portfolio()->first();

        return view('livewire.portfolio.editor', [
            'portfolio' => $portfolio,
            'visits' => $portfolio !== null ? self::visits($portfolio) : null,
            'versions' => $this->versions()->with('resume')->latest('id')->get(),
            'themes' => [
                'clean' => [__('Clean'), __('White cards on a light background.')],
                'bold' => [__('Bold'), __('A coloured band behind your name, and coloured section titles.')],
                'minimal' => [__('Minimal'), __('Plain text with thin lines between sections, like a printed page.')],
            ],
            'sections' => self::sectionNames(),
        ]);
    }

    /** @return array<string, string> */
    public static function sectionNames(): array
    {
        return [
            'photo' => __('Photo'),
            'summary' => __('Summary'),
            'email' => __('Email address'),
            'phone' => __('Phone number'),
            'experience' => __('Experience'),
            'projects' => __('Projects'),
            'education' => __('Education'),
            'skills' => __('Skills'),
            'languages' => __('Languages'),
            'certifications' => __('Certificates'),
            'links' => __('Links'),
        ];
    }

    /**
     * Visitors and views in the last 7 and 30 days, today included, and the sites most
     * of the last 30 days' visitors came from.
     *
     * @return array{week: array{visitors: int, views: int}, month: array{visitors: int, views: int}, referrers: array<string, int>}
     */
    private static function visits(Portfolio $portfolio): array
    {
        $totals = function (int $days) use ($portfolio): array {
            $query = $portfolio->visits()->where('day', '>=', today()->subDays($days - 1)->toDateString());

            return ['visitors' => $query->count(), 'views' => (int) $query->sum('views')];
        };

        /** @var array<string, int> $referrers */
        $referrers = $portfolio->visits()
            ->where('day', '>=', today()->subDays(29)->toDateString())
            ->whereNotNull('referrer')
            ->selectRaw('referrer, count(*) as visitors')
            ->groupBy('referrer')
            ->orderByDesc('visitors')
            ->orderBy('referrer')
            ->limit(5)
            ->pluck('visitors', 'referrer')
            ->map(fn (mixed $count): int => is_numeric($count) ? (int) $count : 0)
            ->all();

        return ['week' => $totals(7), 'month' => $totals(30), 'referrers' => $referrers];
    }

    /** An address made from the name that no one has yet, such as jonas-keller-2. */
    private static function freeSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 36, '');
        $base = trim($base, '-');
        if (mb_strlen($base) < 3) {
            $base = 'portfolio';
        }
        $slug = $base;
        for ($number = 2; Portfolio::query()->where('slug', $slug)->exists(); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $slug;
    }

    /** @return Builder<ResumeVersion> */
    private function versions(): Builder
    {
        return ResumeVersion::query()->whereHas('resume', fn (Builder $query) => $query->where('user_id', $this->user()->id));
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
