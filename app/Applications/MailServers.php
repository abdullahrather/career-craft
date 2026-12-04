<?php

declare(strict_types=1);

namespace App\Applications;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/** Tests of a mail server the person typed in, for sending or reading: a few an hour, together. */
final class MailServers
{
    public const int TESTS_PER_HOUR = 6;

    /** Why the person has to wait before testing another server, or null once they've counted this one. */
    public static function testWait(User $user): ?string
    {
        $key = "mail-server-tests:{$user->id}";
        if (RateLimiter::tooManyAttempts($key, self::TESTS_PER_HOUR)) {
            return __('Checked a moment ago. Try again in :minutes minutes.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]);
        }
        RateLimiter::hit($key, 3600);

        return null;
    }
}
