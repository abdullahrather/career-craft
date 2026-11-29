<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Models\PortfolioVisit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The public portfolio pages, for anyone with the address. A page that isn't published,
 * and a photo or CV it doesn't show, aren't found, except by the signed-in owner, who can
 * look at the page before publishing it.
 */
final class PortfolioController
{
    public function show(Request $request, string $slug): View
    {
        $portfolio = $this->find($slug);
        // The owner's own views, and HEAD requests that only check the page is there, aren't visits.
        if ($portfolio->published && Auth::id() !== $portfolio->user_id && ! $request->isMethod('HEAD')) {
            PortfolioVisit::record($portfolio, $request);
        }
        $profile = $portfolio->user->careerProfile();
        $profile->load(['experiences', 'educations', 'projects', 'skills', 'certifications', 'languages', 'links']);

        return view('portfolio.show', ['portfolio' => $portfolio, 'profile' => $profile, 'name' => $portfolio->user->name]);
    }

    public function photo(string $slug): StreamedResponse
    {
        $portfolio = $this->find($slug);
        $path = $portfolio->user->careerProfile()->photo_path;
        abort_if(! $portfolio->shows('photo') || $path === null || ! Storage::disk('local')->exists($path), 404);

        // Checked again on every visit, so unpublishing or hiding the photo takes it down at once.
        // Before publishing, only the owner's browser may keep it.
        return Storage::disk('local')->response($path, headers: ['Cache-Control' => ($portfolio->published ? 'public' : 'private').', no-cache']);
    }

    public function cv(string $slug): StreamedResponse
    {
        $version = $this->find($slug)->resumeVersion;
        abort_if($version === null || ! Storage::disk('local')->exists($version->pdf_path), 404);

        return Storage::disk('local')->download($version->pdf_path, $version->filename('pdf'));
    }

    private function find(string $slug): Portfolio
    {
        $portfolio = Portfolio::query()->where('slug', $slug)->firstOrFail();
        abort_unless($portfolio->published || Auth::id() === $portfolio->user_id, 404);

        return $portfolio;
    }
}
