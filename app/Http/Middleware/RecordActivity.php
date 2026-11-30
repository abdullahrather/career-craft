<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Controllers\ImpersonationController;
use App\Models\User;
use App\Workspaces\Coaching;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Notes that a signed-in person used the app today, for the active people in the admin
 * panel: one row a day, kept nowhere else and with nothing about what they did. The
 * cache keeps it to one database write a day. An admin signed in as someone doesn't count.
 */
final class RecordActivity
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User && ! $request->session()->has(ImpersonationController::SESSION_KEY) && ! $request->session()->has(Coaching::SESSION_KEY)) {
            $day = today()->toDateString();
            if (Cache::add("active:{$user->id}:{$day}", true, today()->addDay())) {
                DB::table('activity_days')->insertOrIgnore(['user_id' => $user->id, 'day' => $day]);
            }
        }

        return $next($request);
    }
}
