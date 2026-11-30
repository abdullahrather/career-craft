<?php

declare(strict_types=1);

use App\Admin\Flags;
use App\Http\Controllers\ExtensionController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

// The browser extension, with a token made under Settings → Browser extension. It reads the profile and applications, and logs a submitted application.
// It answers "not found" while the extension is switched off for the person.
Route::middleware(['auth:sanctum', 'throttle:60,1', EnsureFeaturesAreActive::using(Flags::EXTENSION)])->prefix('extension')->group(function (): void {
    Route::get('/profile', [ExtensionController::class, 'profile'])->name('extension.profile');
    Route::get('/application', [ExtensionController::class, 'application'])->name('extension.application');
    Route::get('/applications/{id}/documents/{document}', [ExtensionController::class, 'document'])
        ->whereNumber('id')->whereIn('document', ['cv', 'letter'])->name('extension.document');
    Route::post('/applications/{id}/submitted', [ExtensionController::class, 'submitted'])->whereNumber('id')->name('extension.submitted');
});
