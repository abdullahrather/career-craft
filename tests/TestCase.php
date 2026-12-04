<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Pages render without built assets, so tests don't need `npm run build`.
        $this->withoutVite();

        // Never the real storage: the app container shares it with the tests.
        Storage::fake('local');
    }
}
