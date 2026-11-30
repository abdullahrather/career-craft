<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Workspaces\Coaching;
use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified as LaravelVerified;
use Illuminate\Http\Request;

/**
 * Laravel's "verified", except for a coach working in a candidate's account: the workspace
 * made that account, and its address stays unconfirmed until the person takes it over.
 */
final class EnsureEmailIsVerified
{
    public function handle(Request $request, Closure $next, ?string $redirectToRoute = null): mixed
    {
        return Coaching::active() ? $next($request) : (new LaravelVerified)->handle($request, $next, $redirectToRoute);
    }
}
