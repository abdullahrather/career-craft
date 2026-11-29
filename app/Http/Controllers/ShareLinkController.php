<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ShareLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A CV shared through a private link, opened in the browser. Each open is counted, except the owner's own. */
final class ShareLinkController
{
    public function show(Request $request, string $token): StreamedResponse
    {
        $link = ShareLink::query()->where('token', $token)->with('resumeVersion.resume')->firstOrFail();
        $version = $link->resumeVersion;
        abort_unless(Storage::disk('local')->exists($version->pdf_path), 404);

        // A HEAD request only checks the link is there (link checkers do this), so it isn't an open.
        if (! $request->isMethod('HEAD') && $request->user()?->id !== $version->resume->user_id) {
            // One query, so two opens at the same moment both count.
            $link->increment('views', 1, ['last_viewed_at' => now()]);
        }

        // no-store, so opening it again reaches the server and counts; noindex keeps it out of search engines.
        return Storage::disk('local')->response($version->pdf_path, $version->filename('pdf'), [
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
