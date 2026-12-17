<?php

declare(strict_types=1);

use App\Models\CoverLetter;

it('widens the letter form with the arrow keys on the split, and keeps the width after a reload', function (): void {
    $user = candidate();
    $letter = $user->coverLetters()->create(['language' => 'en', 'tone' => 'formal', 'length' => 'standard', 'recipient' => "Nordwind Logistik\nBremen", 'status' => CoverLetter::READY, 'body' => 'I design tools.', 'checked' => true]);
    $this->actingAs($user);

    $width = "Math.round(document.querySelector('[data-letter-split] > div').getBoundingClientRect().width)";
    $page = visit(route('letters.edit', ['id' => $letter->id]))->resize(1440, 900)
        ->assertScript($width, 384)
        ->keys('[data-split-handle]', ['ArrowRight', 'ArrowRight'])
        ->assertAttribute('[data-split-handle]', 'aria-valuenow', '416')
        ->assertScript($width, 416);

    $page->refresh()->assertScript($width, 416)->assertNoSmoke();
});
