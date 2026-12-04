<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\VirusScanner;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

/** An upload ClamAV has found clean. An infected one is deleted straight away. */
final class VirusFree implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        try {
            $found = app(VirusScanner::class)->scan((string) $value->getRealPath());
        } catch (RuntimeException $exception) {
            report($exception);
            $fail(__('Files can’t be checked for viruses right now, so this one wasn’t accepted. Please try again in a moment.'));

            return;
        }

        if ($found !== null) {
            if ($value instanceof TemporaryUploadedFile) {
                $value->delete();
            }
            $fail(__('This file contains a virus (:name), so it wasn’t accepted.', ['name' => $found]));
        }
    }
}
