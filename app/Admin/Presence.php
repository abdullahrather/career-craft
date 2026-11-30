<?php

declare(strict_types=1);

namespace App\Admin;

use App\Http\Controllers\ImpersonationController;
use App\Models\User;
use App\Workspaces\Coaching;
use Illuminate\Support\Facades\Auth;

/**
 * "Online now" through the app's Reverb server: on when broadcasting goes to Reverb and it
 * has its key. Signed-in pages then join the presence channel, except while an admin is
 * signed in as someone, who isn't that person using the app.
 */
final class Presence
{
    public static function enabled(): bool
    {
        return config('broadcasting.default') === 'reverb' && filled(config('broadcasting.connections.reverb.key'));
    }

    /** Whether this page joins the channel. */
    public static function joins(): bool
    {
        return self::enabled() && Auth::user() instanceof User && ! session()->has(ImpersonationController::SESSION_KEY) && ! Coaching::active();
    }
}
