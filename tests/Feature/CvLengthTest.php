<?php

declare(strict_types=1);

use App\Livewire\Resumes\Editor;
use App\Models\Resume;
use App\Resumes\ResumeDocument;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/** A PDF with this many empty A4 pages. */
function pdfOfPages(int $pages): string
{
    $kids = implode(' ', array_map(fn (int $page): string => ($page + 3).' 0 R', range(0, $pages - 1)));
    $objects = ['<< /Type /Catalog /Pages 2 0 R >>', "<< /Type /Pages /Kids [{$kids}] /Count {$pages} >>"];
    foreach (range(1, $pages) as $page) {
        $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] >>';
    }
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objects as $number => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($number + 1)." 0 obj\n{$object}\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }

    return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
}

/**
 * Stands in for the PDF service: the CV takes as many pages as $pages says for the text
 * size (in tenths) and spacing in the HTML it's sent. Returns the list of what was asked.
 */
function fakePdfPages(callable $pages): ArrayObject
{
    $asked = new ArrayObject;
    Http::fake(['gotenberg:3000/*' => function (Request $request) use ($pages, $asked) {
        $html = (string) $request->toPsrRequest()->getBody();
        preg_match('/--size: ([\d.]+)pt;/', $html, $size);
        preg_match('/--space: ([\d.]+)mm;/', $html, $space);
        $tenths = (int) round((float) $size[1] * 10);
        $spacing = (string) array_search((float) $space[1], Resume::SPACINGS, false);
        $asked[] = [$tenths, $spacing];

        return Http::response(pdfOfPages($pages($tenths, $spacing)), 200, ['Content-Type' => 'application/pdf']);
    }]);

    return $asked;
}

describe('Size and spacing', function (): void {
    it('keeps the size and spacing a CV had before they could be chosen', function (): void {
        $user = candidate();
        // Saved as they were then: without a size or spacing.
        $saved = fn (array $settings): Resume => tap(resumeFor($user))->update(['settings' => $settings]);

        expect($saved(['pages' => 1])->look())->toMatchArray(['pages' => 1, 'size' => 95, 'spacing' => 'compact'])
            ->and($saved(['pages' => 2])->look())->toMatchArray(['pages' => 2, 'size' => 105, 'spacing' => 'normal'])
            ->and($saved(['pages' => 5, 'size' => 33, 'spacing' => 'huge'])->look())->toMatchArray(['pages' => 2, 'size' => 105, 'spacing' => 'normal'])
            ->and($saved(['pages' => 0])->look()['pages'])->toBe(0);
    });

    it('lays out the CV in the size and spacing chosen', function (): void {
        $resume = resumeFor(candidate(), 'compact', settings: ['size' => 115, 'spacing' => 'roomy']);

        $html = ResumeDocument::for($resume)->render();

        expect($html)->toContain('--size: 11.5pt;')->toContain('--space: 6.5mm;')
            // The compact template keeps its tighter gaps, from the spacing chosen.
            ->toContain('--space: calc(6.5mm * 0.7);');
    });

    it('saves a size, a spacing and no limit, and a new length brings its own size and spacing', function (): void {
        $user = candidate();
        $resume = resumeFor($user);

        $editor = Livewire::actingAs($user)->test(Editor::class, ['resumeId' => $resume->id])
            ->assertSet('size', 105)->assertSet('spacing', 'normal')
            ->set('size', 115)->set('spacing', 'roomy')
            ->assertHasNoErrors();
        expect($resume->refresh()->look())->toMatchArray(['size' => 115, 'spacing' => 'roomy']);

        $editor->set('pages', 1)->assertSet('size', 95)->assertSet('spacing', 'compact');
        expect($resume->refresh()->look())->toMatchArray(['pages' => 1, 'size' => 95, 'spacing' => 'compact']);

        $editor->set('pages', 0)->assertHasNoErrors()->assertSee('No limit');
        expect($resume->refresh()->look()['pages'])->toBe(0);
    });

    it('turns down a size or spacing it does not offer', function (): void {
        $user = candidate();
        $resume = resumeFor($user, settings: ['size' => 110]);

        Livewire::actingAs($user)->test(Editor::class, ['resumeId' => $resume->id])
            ->set('size', 300)->assertHasErrors('size')
            ->set('spacing', 'squashed')->assertHasErrors('spacing');

        expect($resume->refresh()->look())->toMatchArray(['size' => 110, 'spacing' => 'normal']);
    });
});

describe('Fitting to the length', function (): void {
    it('finds the largest size and roomiest spacing that fit, in a few tries', function (): void {
        $user = candidate();
        $resume = resumeFor($user, settings: ['pages' => 2, 'size' => 120, 'spacing' => 'roomy']);
        // Three pages above 10 pt, and at 10 pt unless the spacing is compact.
        $asked = fakePdfPages(fn (int $size, string $spacing): int => $size > 100 || ($size === 100 && $spacing !== 'compact') ? 3 : 2);

        Livewire::actingAs($user)->test(Editor::class, ['resumeId' => $resume->id])
            ->call('fit')
            ->assertHasNoErrors()
            ->assertSet('size', 100)->assertSet('spacing', 'compact')
            ->assertSee('It fits on 2 pages now, at 10 pt with compact spacing.');

        expect($resume->refresh()->look())->toMatchArray(['size' => 100, 'spacing' => 'compact'])
            ->and(count($asked))->toBeLessThanOrEqual(6);
    });

    it('keeps the settings and says so when even the smallest is too long', function (): void {
        $user = candidate();
        $resume = resumeFor($user, settings: ['pages' => 1, 'size' => 95, 'spacing' => 'compact']);
        $asked = fakePdfPages(fn (): int => 3);

        Livewire::actingAs($user)->test(Editor::class, ['resumeId' => $resume->id])
            ->call('fit')
            ->assertHasErrors('fit')
            ->assertSee('Even the smallest text and tightest spacing take 3 pages.');

        expect($resume->refresh()->look())->toMatchArray(['size' => 95, 'spacing' => 'compact'])
            ->and($asked->getArrayCopy())->toBe([[90, 'compact']]);
    });

    it('keeps the size and spacing chosen when they already fit', function (): void {
        $user = candidate();
        $resume = resumeFor($user, settings: ['pages' => 2, 'size' => 110, 'spacing' => 'normal']);
        fakePdfPages(fn (): int => 1);

        Livewire::actingAs($user)->test(Editor::class, ['resumeId' => $resume->id])->call('fit')->assertSet('size', 110)->assertSet('spacing', 'normal');
    });

    it('does nothing without a limit', function (): void {
        $user = candidate();
        $asked = fakePdfPages(fn (): int => 9);

        Livewire::actingAs($user)->test(Editor::class, ['resumeId' => resumeFor($user, settings: ['pages' => 0])->id])->call('fit')->assertHasNoErrors();

        expect(count($asked))->toBe(0);
    });

    it('says when the PDF service is down', function (): void {
        $user = candidate();
        Http::fake(['gotenberg:3000/*' => Http::response('down', 503)]);

        Livewire::actingAs($user)->test(Editor::class, ['resumeId' => resumeFor($user)->id])->call('fit')
            ->assertHasErrors('fit')->assertSee('The PDF could not be made.');
    });
});
