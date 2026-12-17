<?php

declare(strict_types=1);

it('loads the public pages without JavaScript errors or console messages', function (): void {
    visit(['/', '/login', '/register', '/forgot-password', '/help'])->assertNoSmoke();
});

it('gives the browser the built styles and scripts, not the dev server’s', function (): void {
    visit('/login')
        ->assertSourceHas('/build/assets/')
        ->assertSourceMissing('localhost:5173');
});

it('keeps an outline on a focused field in High Contrast mode, where the focus ring disappears', function (): void {
    // The ring is a box-shadow, which forced-colors mode drops, so a focused field needs an outline there.
    $outlined = visit('/login')->script(<<<'JS'
        (() => {
            const field = document.querySelector('.field input');
            field.focus();
            const walk = (rules, forced) => [...rules].some((rule) => {
                const inForced = forced || (rule.conditionText ?? '').includes('forced-colors');
                if (inForced && rule.selectorText && field.matches(rule.selectorText)
                    && rule.style.outlineStyle && rule.style.outlineStyle !== 'none') {
                    return true;
                }
                return rule.cssRules ? walk(rule.cssRules, inForced) : false;
            });
            return [...document.styleSheets].some((sheet) => walk(sheet.cssRules, false));
        })()
        JS);

    expect($outlined)->toBeTrue();
});
