<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Workspaces\Coaching;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While a coach works in a candidate's account, the account itself stays the candidate's:
 * settings, password, two-factor login, email confirmation, plan and payments, starting a
 * workspace of its own, and answering invitations. ("workspace" alone, so the way back at
 * workspace/back stays open.)
 */
final class KeepAccountSettingsFromCoaches
{
    private const array ACCOUNT_PATHS = ['settings', 'settings/*', 'user/*', 'email/verification-notification', 'billing/*', 'redeem', 'workspace', 'invitations/*'];

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(Coaching::active() && $request->is(...self::ACCOUNT_PATHS), 403);

        return $next($request);
    }
}
