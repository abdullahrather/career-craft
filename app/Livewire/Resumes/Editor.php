<?php

declare(strict_types=1);

namespace App\Livewire\Resumes;

use App\Insights\SearchStats;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Resumes\FitToPages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * How a CV looks and what it shows. Every change is saved at once, and the preview
 * reloads to show it.
 */
final class Editor extends Component
{
    #[Locked]
    public int $resumeId;

    public string $name = '';

    public string $language = 'en';

    public string $template = 'classic';

    public string $font = '';

    public string $accent = '';

    /** 1, 2, or 0 for no limit. */
    public int $pages = 2;

    /** In tenths of a point. */
    public int $size = 105;

    public string $spacing = 'normal';

    /** What fitting to the page count found, to say so. */
    public ?string $fitted = null;

    /** @var list<string> */
    public array $sections = [];

    /** @var list<string> */
    public array $hidden = [];

    public bool $photo = false;

    public bool $signature = false;

    public function mount(int $resumeId): void
    {
        $this->resumeId = $resumeId;
        $resume = $this->resume();
        $look = $resume->look();
        $this->name = $resume->name;
        $this->language = $resume->language;
        $this->template = $resume->template;
        $this->font = $look['font'];
        $this->accent = $look['accent'];
        $this->pages = $look['pages'];
        $this->size = $look['size'];
        $this->spacing = $look['spacing'];
        $this->sections = $look['sections'];
        $this->hidden = $look['hidden'];
        $this->photo = $look['photo'];
        $this->signature = $look['signature'];
    }

    public function updated(string $property): void
    {
        // A new template brings its own font, colour, section order, photo and signature; the person can change them again.
        if ($property === 'template' && array_key_exists($this->template, Resume::TEMPLATES)) {
            $defaults = Resume::defaults($this->template);
            $this->font = $defaults['font'];
            $this->accent = $defaults['accent'];
            $this->sections = $defaults['sections'];
            $this->photo = $defaults['photo'];
            $this->signature = $defaults['signature'];
        }
        // A new length brings a text size and spacing that suit it; the person can change them again.
        if ($property === 'pages' && in_array($this->pages, Resume::LENGTHS, true)) {
            $this->size = Resume::sizeFor($this->pages);
            $this->spacing = Resume::spacingFor($this->pages);
        }
        $this->fitted = null;
        $this->save();
    }

    /**
     * Makes the CV fit the length chosen: the largest text size and roomiest spacing at
     * which it does, found by making the PDF.
     */
    public function fit(FitToPages $fit): void
    {
        $this->resetErrorBag('fit');
        $this->fitted = null;
        if ($this->pages === 0) {
            return;
        }

        try {
            $found = $fit->find($this->resume(), $this->pages);
        } catch (ConnectionException|RequestException $exception) {
            report($exception);
            $this->addError('fit', __('The PDF could not be made. Check that the PDF service is running: docker compose up -d gotenberg'));

            return;
        }

        if (! $found['fits']) {
            $this->addError('fit', __('Even the smallest text and tightest spacing take :count pages. Hide a section or shorten some entries.', ['count' => $found['pages']]));

            return;
        }

        $this->size = $found['size'];
        $this->spacing = $found['spacing'];
        $this->save();
        $this->fitted = trans_choice('{1} It fits on 1 page now, at :size pt with :spacing spacing.|[2,*] It fits on :count pages now, at :size pt with :spacing spacing.', $found['pages'], [
            'size' => self::points($found['size']),
            'spacing' => mb_strtolower(self::spacingNames()[$found['spacing']]),
        ]);
    }

    /** @return array<string, string> */
    public static function spacingNames(): array
    {
        return ['compact' => __('Compact'), 'normal' => __('Normal'), 'roomy' => __('Roomy')];
    }

    /** "10.5" or "11", in the reader's language: "10,5" in German. */
    public static function points(int $tenths): string
    {
        return $tenths % 10 === 0 ? (string) ($tenths / 10) : number_format($tenths / 10, 1, app()->getLocale() === 'de' ? ',' : '.', '');
    }

    /** Shows or hides a section. */
    public function toggle(string $section): void
    {
        abort_unless(in_array($section, Resume::SECTIONS, true), 404);
        $this->hidden = in_array($section, $this->hidden, true)
            ? array_values(array_diff($this->hidden, [$section]))
            : [...$this->hidden, $section];
        $this->save();
    }

    /** Moves a section up (-1) or down (+1). */
    public function move(string $section, int $direction): void
    {
        $index = array_search($section, $this->sections, true);
        abort_if($index === false, 404);
        $other = $index + ($direction < 0 ? -1 : 1);
        if (! isset($this->sections[$other])) {
            return;
        }
        $sections = $this->sections;
        [$sections[$index], $sections[$other]] = [$sections[$other], $sections[$index]];
        $this->sections = array_values($sections);
        $this->save();
    }

    /** Saves the CV as it is now: PDF, Word file and the read-back check. */
    public function saveVersion(): void
    {
        try {
            ResumeVersion::saveFrom($this->resume());
            $this->dispatch('version-saved');
        } catch (ConnectionException|RequestException $exception) {
            report($exception);
            $this->addError('version', __('The PDF could not be made. Check that the PDF service is running: docker compose up -d gotenberg'));
        }
    }

    public function render(): View
    {
        $resume = $this->resume();

        return view('livewire.resumes.editor', [
            'resume' => $resume,
            'versions' => $resume->versions()->get(),
            'hasPhoto' => $resume->user->careerProfile()->photo_path !== null,
            'results' => SearchStats::for($resume->user)->byVersion(),
        ]);
    }

    /**
     * Saves every valid field. An invalid one (say, an emptied name) keeps its saved
     * value and shows its error, without holding up the rest.
     */
    private function save(): void
    {
        $validator = Validator::make([
            'name' => $this->name,
            'language' => $this->language,
            'template' => $this->template,
            'font' => $this->font,
            'accent' => $this->accent,
            'pages' => $this->pages,
            'size' => $this->size,
            'spacing' => $this->spacing,
            'sections' => $this->sections,
            'hidden' => $this->hidden,
            'photo' => $this->photo,
            'signature' => $this->signature,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'language' => ['required', Rule::in(Resume::LANGUAGES)],
            'template' => ['required', Rule::in(array_keys(Resume::TEMPLATES))],
            'font' => ['required', Rule::in(array_keys(Resume::FONTS))],
            'accent' => ['required', Rule::in(Resume::ACCENTS)],
            'pages' => ['required', Rule::in(Resume::LENGTHS)],
            'size' => ['required', Rule::in(Resume::SIZES)],
            'spacing' => ['required', Rule::in(array_keys(Resume::SPACINGS))],
            'sections' => ['array'],
            'sections.*' => [Rule::in(Resume::SECTIONS)],
            'hidden' => ['array'],
            'hidden.*' => [Rule::in(Resume::SECTIONS)],
            'photo' => ['boolean'],
            'signature' => ['boolean'],
        ], attributes: ['name' => __('Name')]);

        $this->resetErrorBag();
        $failed = [];
        foreach ($validator->errors()->messages() as $field => $messages) {
            $this->addError($field, $messages[0]);
            // A failing "sections.0" counts against all of "sections".
            $failed[explode('.', $field)[0]] = true;
        }
        $resume = $this->resume();
        $look = $resume->look();
        $ok = fn (string $field): bool => ! isset($failed[$field]);

        $resume->update([
            'name' => $ok('name') ? trim($this->name) : $resume->name,
            'language' => $ok('language') ? $this->language : $resume->language,
            'template' => $ok('template') ? $this->template : $resume->template,
            'settings' => [
                'font' => $ok('font') ? $this->font : $look['font'],
                'accent' => $ok('accent') ? $this->accent : $look['accent'],
                'pages' => $ok('pages') ? $this->pages : $look['pages'],
                'size' => $ok('size') ? $this->size : $look['size'],
                'spacing' => $ok('spacing') ? $this->spacing : $look['spacing'],
                'sections' => $ok('sections') ? $this->sections : $look['sections'],
                'hidden' => $ok('hidden') ? $this->hidden : $look['hidden'],
                'photo' => $this->photo,
                'signature' => $this->signature,
            ],
        ]);
        $this->dispatch('resume-saved');
    }

    private function resume(): Resume
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user->resumes()->findOrFail($this->resumeId);
    }
}
