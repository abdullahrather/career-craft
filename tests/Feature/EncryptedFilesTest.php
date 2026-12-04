<?php

declare(strict_types=1);

use App\Support\EncryptedFilesystem;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/** The real documents disk (not a fake), in a folder of its own for the test. */
function documentsDisk(): string
{
    $root = storage_path('framework/testing/encrypted-'.uniqid());
    config(['filesystems.disks.local.root' => $root]);
    Storage::forgetDisk('local');

    return $root;
}

afterEach(function (): void {
    foreach (File::glob(storage_path('framework/testing/encrypted-*')) as $root) {
        File::deleteDirectory($root);
    }
    Storage::forgetDisk('local');
});

it('keeps documents encrypted on disk and gives the app the plain contents', function (): void {
    $root = documentsDisk();

    Storage::disk('local')->put('applications/7/cv.pdf', '%PDF-1.7 Lena Brandt, Product designer');

    $stored = (string) file_get_contents("{$root}/applications/7/cv.pdf");
    expect($stored)->not->toContain('Lena Brandt')
        ->and(EncryptedFilesystem::isEncrypted($stored))->toBeTrue()
        ->and(Storage::disk('local')->get('applications/7/cv.pdf'))->toBe('%PDF-1.7 Lena Brandt, Product designer');
});

it('sends the plain file in downloads, with its real size and type', function (): void {
    documentsDisk();
    $pdf = "%PDF-1.7\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF";
    Storage::disk('local')->put('resume-versions/3/1.pdf', $pdf);

    $response = Storage::disk('local')->download('resume-versions/3/1.pdf', 'cv.pdf');

    ob_start();
    $response->sendContent();
    $sent = (string) ob_get_clean();
    expect($sent)->toBe($pdf)
        ->and($response->headers->get('Content-Length'))->toBe((string) strlen($pdf))
        ->and($response->headers->get('Content-Type'))->toBe('application/pdf');
});

it('reads a file from before encryption as it is, and encrypts it on request', function (): void {
    $root = documentsDisk();
    File::ensureDirectoryExists("{$root}/photos");
    File::put("{$root}/photos/lena.jpg", 'jpeg bytes from before');
    File::ensureDirectoryExists("{$root}/livewire-tmp");
    File::put("{$root}/livewire-tmp/upload.pdf", 'a temporary upload');
    File::put("{$root}/.gitignore", "*\n!.gitignore\n");

    expect(Storage::disk('local')->get('photos/lena.jpg'))->toBe('jpeg bytes from before');

    $this->artisan('careercraft:encrypt-files')->expectsOutput('Encrypted 1 file.')->assertSuccessful();
    expect(EncryptedFilesystem::isEncrypted((string) file_get_contents("{$root}/photos/lena.jpg")))->toBeTrue()
        ->and(Storage::disk('local')->get('photos/lena.jpg'))->toBe('jpeg bytes from before')
        ->and(file_get_contents("{$root}/livewire-tmp/upload.pdf"))->toBe('a temporary upload')
        ->and(file_get_contents("{$root}/.gitignore"))->toBe("*\n!.gitignore\n");

    $this->artisan('careercraft:encrypt-files')->expectsOutput('Encrypted 0 files.')->assertSuccessful();
});

it('refuses a file whose encrypted contents were changed', function (): void {
    $root = documentsDisk();
    Storage::disk('local')->put('photos/lena.jpg', 'jpeg bytes');
    $payload = json_decode((string) base64_decode((string) file_get_contents("{$root}/photos/lena.jpg")), true);
    $payload['value'] = base64_encode('someone else’s bytes');
    File::put("{$root}/photos/lena.jpg", base64_encode((string) json_encode($payload)));

    expect(fn () => Storage::disk('local')->get('photos/lena.jpg'))->toThrow(DecryptException::class);
});

it('keeps uploads being checked, and code batches, unencrypted', function (): void {
    expect(config('livewire.temporary_file_upload.disk'))->toBe('plain')
        ->and(config('filesystems.disks.plain.driver'))->toBe('local');
});
