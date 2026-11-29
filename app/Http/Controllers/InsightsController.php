<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Insights\SearchStats;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** How the job search is going, from the person's own applications. */
final class InsightsController
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return view('insights', ['stats' => SearchStats::for($user)]);
    }
}
