<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Operations\Alerts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/** Shows the queue worker is running: it notes when it last ran (see App\Operations\Alerts). */
final class QueueHeartbeat implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        Cache::forever(Alerts::HEARTBEAT, now()->getTimestamp());
    }
}
