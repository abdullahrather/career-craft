<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Asks ClamAV's clamd whether a file holds a virus, over its INSTREAM protocol. Scanning is on
 * when CLAMAV_HOST is set; then a clamd that can't be reached means no upload is accepted.
 */
final class VirusScanner
{
    private const int CHUNK = 8192;

    public function enabled(): bool
    {
        return filled(config('services.clamav.host'));
    }

    /**
     * What ClamAV found in the file, or null when it's clean or scanning is off.
     *
     * @throws RuntimeException When clamd can't be reached or doesn't answer as expected.
     */
    public function scan(string $path): ?string
    {
        if (! $this->enabled()) {
            return null;
        }

        $address = sprintf('tcp://%s:%d', config()->string('services.clamav.host'), config()->integer('services.clamav.port', 3310));
        $file = @fopen($path, 'rb');
        if ($file === false) {
            throw new RuntimeException("The upload at {$path} can't be read.");
        }
        $socket = @stream_socket_client($address, $code, $error, 5);
        if ($socket === false) {
            fclose($file);

            throw new RuntimeException("ClamAV at {$address} can't be reached: {$error}");
        }
        stream_set_timeout($socket, 60);

        // A file sent only in part could be called clean, so any failed read or write stops here.
        try {
            self::send($socket, "zINSTREAM\0");
            while (($chunk = @fread($file, self::CHUNK)) !== '') {
                if ($chunk === false) {
                    throw new RuntimeException("The upload at {$path} couldn't be read completely.");
                }
                self::send($socket, pack('N', strlen($chunk)).$chunk);
            }
            self::send($socket, pack('N', 0));
        } catch (RuntimeException $exception) {
            fclose($socket);

            throw $exception;
        } finally {
            fclose($file);
        }
        $reply = trim((string) stream_get_contents($socket), "\0\n ");
        fclose($socket);

        // "stream: OK", or "stream: <signature> FOUND".
        if ($reply === 'stream: OK') {
            return null;
        }
        if (preg_match('/^stream: (.+) FOUND$/', $reply, $match) === 1) {
            return $match[1];
        }

        throw new RuntimeException("ClamAV answered: {$reply}");
    }

    /** @param resource $socket */
    private static function send($socket, string $data): void
    {
        if (@fwrite($socket, $data) !== strlen($data)) {
            throw new RuntimeException('ClamAV stopped taking the upload part way.');
        }
    }
}
