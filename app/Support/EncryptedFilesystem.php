<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Encryption\Encrypter;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\MimeTypeDetection\FinfoMimeTypeDetector;

/**
 * Keeps every file encrypted on disk with the app key (AES-256 with a MAC, as Laravel's
 * Crypt), and hands back the plain contents to the app. A file stored before encryption
 * was turned on is read as it is, until `careercraft:encrypt-files` encrypts it.
 */
final readonly class EncryptedFilesystem implements FilesystemAdapter
{
    public function __construct(private FilesystemAdapter $files, private Encrypter $encrypter) {}

    /** Whether stored contents are one of Laravel's encrypted payloads, rather than a file from before. */
    public static function isEncrypted(string $stored): bool
    {
        $payload = json_decode((string) base64_decode($stored, true), true);

        return is_array($payload) && isset($payload['iv'], $payload['value'], $payload['mac']);
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $this->files->write($path, $this->encrypter->encryptString($contents), $config);
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->write($path, (string) stream_get_contents($contents), $config);
    }

    public function read(string $path): string
    {
        $stored = $this->files->read($path);

        return self::isEncrypted($stored) ? $this->encrypter->decryptString($stored) : $stored;
    }

    public function readStream(string $path)
    {
        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) {
            return $this->files->readStream($path);
        }
        fwrite($stream, $this->read($path));
        rewind($stream);

        return $stream;
    }

    /** The size of the plain contents, which is what a download sends. */
    public function fileSize(string $path): FileAttributes
    {
        return new FileAttributes($path, strlen($this->read($path)));
    }

    /** From the plain contents: the encrypted ones would all look like text. */
    public function mimeType(string $path): FileAttributes
    {
        return new FileAttributes($path, mimeType: (new FinfoMimeTypeDetector)->detectMimeType($path, $this->read($path)) ?? 'application/octet-stream');
    }

    public function fileExists(string $path): bool
    {
        return $this->files->fileExists($path);
    }

    public function directoryExists(string $path): bool
    {
        return $this->files->directoryExists($path);
    }

    public function delete(string $path): void
    {
        $this->files->delete($path);
    }

    public function deleteDirectory(string $path): void
    {
        $this->files->deleteDirectory($path);
    }

    public function createDirectory(string $path, Config $config): void
    {
        $this->files->createDirectory($path, $config);
    }

    public function setVisibility(string $path, string $visibility): void
    {
        $this->files->setVisibility($path, $visibility);
    }

    public function visibility(string $path): FileAttributes
    {
        return $this->files->visibility($path);
    }

    public function lastModified(string $path): FileAttributes
    {
        return $this->files->lastModified($path);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        return $this->files->listContents($path, $deep);
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->files->move($source, $destination, $config);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $this->files->copy($source, $destination, $config);
    }
}
