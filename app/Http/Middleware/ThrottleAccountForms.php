<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * The account forms that check a password or send an email (Fortify's and our own) get the
 * "account-forms" limit, against password guessing and floods of emails. Fortify registers
 * its routes itself, so they're picked out here by path.
 */
final class ThrottleAccountForms
{
    private const array PATHS = ['register', 'forgot-password', 'reset-password', 'user/confirm-password', 'user/password', 'settings/password'];

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') || ! $request->is(...self::PATHS)) {
            return $next($request);
        }

        return app(ThrottleRequests::class)->handle($request, $next, 'account-forms');
    }
}
