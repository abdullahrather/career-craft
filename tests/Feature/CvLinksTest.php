<?php

declare(strict_types=1);

use App\Livewire\Resumes\Editor;
use App\Models\Resume;
use App\Models\User;
use App\Resumes\DocxWriter;
use App\Resumes\ResumeDocument;
use Livewire\Livewire;

/** A candidate with a website and a LinkedIn profile. */
function candidateWithLinks(): User
{
    $user = candidate();
    $user->careerProfile()->links()->create(['label' => 'Website', 'url' => 'https://www.lena-brandt.example.com/', 'position' => 1]);
    $user->careerProfile()->links()->create(['label' => 'LinkedIn', 'url' => 'https://linkedin.com/in/lena-brandt', 'position' => 2]);

    return $user;
}

/** One file from inside a Word file. */
function wordPart(string $docx, string $name): string
{
    $path = (string) tempnam(sys_get_temp_dir(), 'docx');
    file_put_contents($path, $docx);
    $zip = new ZipArchive;
    $zip->open($path);
    $part = (string) $zip->getFromName($name);
    $zip->close();
    unlink($path);

    return $part;
}

it('shortens an address for reading', function (string $url, string $short): void {
    expect(ResumeDocument::shortUrl($url))->toBe($short);
})->with([
    ['https://www.lena-brandt.example.com/', 'lena-brandt.example.com'],
    ['http://abdullah.example.com/', 'abdullah.example.com'],
    ['https://linkedin.com/in/lena-brandt', 'linkedin.com/in/lena-brandt'],
    ['HTTPS://WWW.Example.com/path/', 'Example.com/path'],
]);

it('shows the links at the top of every template, short and clickable, with no links section', function (string $template): void {
    $user = candidateWithLinks();
    $html = cvPage($user, resumeFor($user, $template)->id)->getContent();
    $text = (string) preg_replace('/\s+/', ' ', strip_tags($html));

    expect($html)->toContain('<a href="https://www.lena-brandt.example.com/">lena-brandt.example.com</a>')
        ->and($html)->toContain('<a href="https://linkedin.com/in/lena-brandt">linkedin.com/in/lena-brandt</a>')
        ->and(strpos($text, 'lena-brandt.example.com'))->toBeLessThan(strpos($text, 'Senior product designer'))
        ->and($text)->not->toContain('Links');
})->with(array_keys(Resume::TEMPLATES));

it('labels the links in the Lebenslauf\'s personal details', function (): void {
    $user = candidateWithLinks();
    $text = (string) preg_replace('/\s+/', ' ', strip_tags(cvPage($user, resumeFor($user, 'lebenslauf', 'de')->id)->getContent()));

    expect($text)->toContain('LinkedIn&nbsp;linkedin.com/in/lena-brandt')
        ->and(strpos($text, 'linkedin.com'))->toBeLessThan(strpos($text, 'Berufserfahrung'));
});

it('can hide the links, and CVs that hid them before keep them hidden', function (): void {
    $user = candidateWithLinks();
    $hidden = resumeFor($user, settings: ['sections' => [...Resume::SECTIONS, 'links'], 'hidden' => ['links']]);

    expect($hidden->look()['sections'])->toBe(Resume::SECTIONS)
        ->and($hidden->look()['hidden'])->toBe(['links'])
        ->and(cvPage($user, $hidden->id)->getContent())->not->toContain('linkedin.com');

    $resume = resumeFor($user);
    Livewire::actingAs($user)->test(Editor::class, ['resumeId' => $resume->id])
        ->assertSee('Show my links at the top, next to my email')
        ->call('toggle', 'links')
        ->assertHasNoErrors();

    expect($resume->fresh()->look()['hidden'])->toBe(['links'])
        ->and(cvPage($user, $resume->id)->getContent())->not->toContain('linkedin.com');
});

it('puts clickable links in the Word file too', function (string $template): void {
    $docx = (new DocxWriter)->write(ResumeDocument::for(resumeFor(candidateWithLinks(), $template)));

    expect(wordPart($docx, 'word/document.xml'))->toContain('linkedin.com/in/lena-brandt')
        ->and(wordPart($docx, 'word/_rels/document.xml.rels'))->toContain('Target="https://linkedin.com/in/lena-brandt"');
})->with(['classic', 'lebenslauf']);
