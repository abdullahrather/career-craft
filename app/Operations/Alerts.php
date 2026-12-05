<?php

declare(strict_types=1);

namespace App\Operations;

use App\Admin\Access;
use App\Jobs\QueueHeartbeat;
use App\Models\User;
use App\Notifications\OperationsAlert;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Throwable;

/**
 * Emails admins, and roles allowed to see how the app is running, when something goes wrong:
 * failed jobs, a queue that backs up or stops, an old backup, Reverb down, or an error. Each
 * kind of alert goes at most once an hour, and it is sent straight away, not queued, so it
 * arrives while the queue is down too. It needs the database and mail to work.
 */
final class Alerts
{
    /** Jobs waiting before the queue counts as backed up. */
    public const int BACKLOG = 100;

    /** Minutes without a heartbeat job before the queue counts as stopped. */
    public const int SILENT_MINUTES = 15;

    /** Hours after which the latest backup counts as too old (a day, and some slack). */
    public const int BACKUP_HOURS = 26;

    public const string HEARTBEAT = 'operations:queue-heartbeat';

    /**
     * Checks the queue, backups and Reverb, alerts about what is wrong and gives it back.
     *
     * @return array<string, Closure(): string> each problem's message by kind, in the current language when called
     */
    public static function check(): array
    {
        $problems = [];

        $failed = DB::table('failed_jobs')->where('failed_at', '>=', now()->subHour())->count();
        if ($failed > 0) {
            $problems['failed-jobs'] = fn (): string => trans_choice('{1} :count job failed in the last hour.|[2,*] :count jobs failed in the last hour.', $failed);
        }

        $waiting = Queue::size();
        if ($waiting > self::BACKLOG) {
            $problems['queue-backlog'] = fn (): string => __(':count jobs are waiting in the queue.', ['count' => $waiting]);
        }

        // The worker runs a small job each check; when the last one ran long ago, it has stopped.
        $heartbeat = Cache::get(self::HEARTBEAT);
        if (is_int($heartbeat) && $heartbeat < now()->subMinutes(self::SILENT_MINUTES)->getTimestamp()) {
            $minutes = (int) round((now()->getTimestamp() - $heartbeat) / 60);
            $problems['queue-stopped'] = fn (): string => __('The queue worker hasn’t run a job for :minutes minutes.', ['minutes' => $minutes]);
        }
        QueueHeartbeat::dispatch();

        $backups = Backups::all();
        $latest = $backups === [] ? null : filemtime($backups[count($backups) - 1]);
        if ($latest === null || $latest === false) {
            $problems['backup'] = fn (): string => __('There is no backup yet.');
        } elseif ($latest < now()->subHours(self::BACKUP_HOURS)->getTimestamp()) {
            $hours = (int) floor((now()->getTimestamp() - $latest) / 3600);
            $problems['backup'] = fn (): string => __('The latest backup is :hours hours old.', ['hours' => $hours]);
        }

        if (config('broadcasting.default') === 'reverb') {
            $host = config('broadcasting.connections.reverb.options.host');
            $host = is_string($host) && $host !== '' ? $host : 'localhost';
            // A number from .env comes as text.
            $port = config('broadcasting.connections.reverb.options.port');
            $port = is_numeric($port) ? (int) $port : 443;
            $socket = @stream_socket_client("tcp://{$host}:{$port}", $code, $error, 3);
            if ($socket === false) {
                $problems['reverb'] = fn (): string => __('Reverb at :address can’t be reached, so “Online now” is stuck.', ['address' => "{$host}:{$port}"]);
            } else {
                fclose($socket);
            }
        }

        foreach ($problems as $kind => $text) {
            self::send($kind, $text);
        }

        return $problems;
    }

    /** An error the app reported: one alert an hour for each place it happens. */
    public static function exception(Throwable $e): void
    {
        $place = Str::after($e->getFile(), base_path().'/').':'.$e->getLine();
        $message = Str::limit($e->getMessage(), 300);
        self::send('exception:'.md5($e::class.$place), fn (): string => __(':class at :place: :message', ['class' => $e::class, 'place' => $place, 'message' => $message]));
    }

    /** @param  Closure(): string  $text */
    private static function send(string $kind, Closure $text): void
    {
        $key = "operations:alert:{$kind}";
        try {
            if (! Cache::add($key, true, now()->addHour())) {
                return;
            }
            $team = User::role(Access::ADMIN)->get()->merge(User::permission(Access::OPERATIONS)->get())->unique('id');
            Notification::send($team, new OperationsAlert($text));
        } catch (Throwable) {
            // An alert that can't go out mustn't become an error of its own; the next check tries again.
            try {
                Cache::forget($key);
            } catch (Throwable) {
            }
        }
    }
}
