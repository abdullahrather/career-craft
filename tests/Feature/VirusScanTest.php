<?php

declare(strict_types=1);

use App\Ai\AiSettings;
use App\Livewire\Applications\MockInterview as MockInterviewPage;
use App\Livewire\Profile\Import;
use App\Livewire\Profile\Photo;
use App\Livewire\Workspace\Branding;
use App\Models\Application;
use App\Models\User;
use App\Models\Workspace;
use App\Support\VirusScanner;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

/**
 * A stand-in for clamd on a free local port: it answers each INSTREAM scan with $reply,
 * appends what it was sent to $received, and gives back its port. Stopped after each test.
 *
 * @return array{int, string}
 */
function fakeClamd(string $reply): array
{
    $received = (string) tempnam(sys_get_temp_dir(), 'clamd-');
    $script = <<<'PHP'
        $server = stream_socket_server('tcp://127.0.0.1:0');
        echo explode(':', (string) stream_socket_get_name($server, false))[1], "\n";
        while ($connection = @stream_socket_accept($server, 30)) {
            $read = function (int $length) use ($connection): string { $data = ''; while (strlen($data) < $length && ! feof($connection)) { $data .= fread($connection, $length - strlen($data)); } return $data; };
            $command = $read(10);
            $data = '';
            while (($length = unpack('N', $read(4))[1]) > 0) { $data .= $read($length); }
            file_put_contents($argv[2], $command.'|'.$data, FILE_APPEND);
            fwrite($connection, $argv[1]."\0");
            fclose($connection);
        }
        PHP;
    $process = proc_open([PHP_BINARY, '-r', $script, '--', $reply, $received], [1 => ['pipe', 'w']], $pipes);
    $GLOBALS['fake_clamd'][] = $process;
    $port = (int) trim((string) fgets($pipes[1]));
    config(['services.clamav.host' => '127.0.0.1', 'services.clamav.port' => $port]);

    return [$port, $received];
}

/** ClamAV finds $found in every file (null: nothing), or can't be reached. */
function scannerFinding(?string $found, bool $down = false): void
{
    if ($down) {
        // Nothing listens on port 1.
        config(['services.clamav.host' => '127.0.0.1', 'services.clamav.port' => 1]);

        return;
    }
    fakeClamd($found === null ? 'stream: OK' : "stream: {$found} FOUND");
}

afterEach(function (): void {
    foreach ($GLOBALS['fake_clamd'] ?? [] as $process) {
        proc_terminate($process);
        proc_close($process);
    }
    $GLOBALS['fake_clamd'] = [];
});

const INFECTED = 'This file contains a virus (Eicar-Test-Signature), so it wasn’t accepted.';

describe('Talking to clamd', function (): void {
    it('streams the file and reads a clean answer', function (): void {
        [, $received] = fakeClamd('stream: OK');
        $file = tempnam(sys_get_temp_dir(), 'cv-');
        file_put_contents($file, str_repeat('Lena Brandt, Product designer. ', 1000));

        expect(app(VirusScanner::class)->scan($file))->toBeNull()
            ->and(file_get_contents($received))->toBe("zINSTREAM\0|".str_repeat('Lena Brandt, Product designer. ', 1000));
    });

    it('names what it found', function (): void {
        fakeClamd('stream: Eicar-Test-Signature FOUND');
        $file = tempnam(sys_get_temp_dir(), 'cv-');
        file_put_contents($file, 'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR');

        expect(app(VirusScanner::class)->scan($file))->toBe('Eicar-Test-Signature');
    });

    it('fails on an answer it doesn’t understand, or when clamd can’t be reached', function (): void {
        fakeClamd('INSTREAM size limit exceeded. ERROR');
        $file = tempnam(sys_get_temp_dir(), 'cv-');
        file_put_contents($file, 'cv');

        expect(fn () => app(VirusScanner::class)->scan($file))->toThrow(RuntimeException::class, 'ClamAV answered: INSTREAM size limit exceeded. ERROR');

        scannerFinding(null, down: true);
        expect(fn () => app(VirusScanner::class)->scan($file))->toThrow(RuntimeException::class, "ClamAV at tcp://127.0.0.1:1 can't be reached");
    });

    it('fails plainly, without connecting, when the upload can’t be read', function (): void {
        [, $received] = fakeClamd('stream: OK');

        expect(fn () => app(VirusScanner::class)->scan('/no/such/upload'))->toThrow(RuntimeException::class, 'The upload at /no/such/upload can\'t be read.')
            ->and(file_get_contents($received))->toBe('');
    });

    it('fails, rather than calling a file clean, when reading it breaks off part way', function (): void {
        fakeClamd('stream: OK');
        // A file whose first 8 KB read fine, and then can't be read.
        stream_wrapper_register('brokenupload', new class
        {
            public mixed $context;

            private int $reads = 0;

            public function stream_open(): bool
            {
                return true;
            }

            public function stream_read(int $count): string|false
            {
                return $this->reads++ === 0 ? str_repeat('x', $count) : false;
            }

            public function stream_eof(): bool
            {
                return false;
            }
        }::class);

        try {
            expect(fn () => app(VirusScanner::class)->scan('brokenupload://cv.pdf'))->toThrow(RuntimeException::class, 'The upload at brokenupload://cv.pdf couldn\'t be read completely.');
        } finally {
            stream_wrapper_unregister('brokenupload');
        }
    });

    it('scans nothing while CLAMAV_HOST isn’t set', function (): void {
        config(['services.clamav.host' => null]);

        expect(app(VirusScanner::class)->scan('/no/such/file'))->toBeNull();
    });
});

describe('Uploads', function (): void {
    it('turns away an infected photo, and deletes the upload', function (): void {
        scannerFinding('Eicar-Test-Signature');
        $user = User::factory()->create();

        $page = Livewire::actingAs($user)->test(Photo::class)
            ->set('photo', UploadedFile::fake()->image('me.jpg', 600, 800))
            ->call('save')
            ->assertHasErrors(['photo' => INFECTED]);

        expect($user->careerProfile()->photo_path)->toBeNull()
            ->and($page->get('photo')->exists())->toBeFalse();
    });

    it('turns away an infected CV, LinkedIn export, logo or recording', function (): void {
        scannerFinding('Eicar-Test-Signature');
        $owner = User::factory()->create();
        Workspace::start($owner, 'Karriere Nord');
        (new AiSettings(whisperUrl: 'http://host.docker.internal:8001/v1', whisperModel: 'Systran/faster-whisper-small'))->save();
        $mock = Application::track($owner, ['title' => 'Recruiter'])->mockInterviews()->create(['locale' => 'en', 'questions' => ['Tell me about yourself.'], 'messages' => [
            ['role' => 'interviewer', 'text' => 'Hello. Tell me about yourself.', 'kind' => 'question', 'index' => 0],
        ]]);
        $silence = str_repeat("\0", 1600);
        $wav = 'RIFF'.pack('V', 36 + strlen($silence)).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16).'data'.pack('V', strlen($silence)).$silence;

        Livewire::actingAs($owner)->test(Import::class)
            ->set('cv', UploadedFile::fake()->createWithContent('cv.pdf', pdfWith(['Lena Brandt', 'Product designer at Hafenblick Studio in Hamburg since 2021'])))
            ->assertHasErrors(['cv' => INFECTED])
            ->set('linkedin', UploadedFile::fake()->createWithContent('linkedin.zip', zipWith(['Profile.csv' => "First Name,Last Name\nLena,Brandt\n"])))
            ->assertHasErrors(['linkedin' => INFECTED]);
        Livewire::actingAs($owner)->test(Branding::class)
            ->set('logo', UploadedFile::fake()->image('logo.png', 800, 400))->call('save')->assertHasErrors(['logo' => INFECTED]);
        Livewire::actingAs($owner)->test(MockInterviewPage::class, ['id' => $mock->application_id])
            ->set('recording', UploadedFile::fake()->createWithContent('answer.wav', $wav))->call('transcribe')->assertHasErrors(['recording' => INFECTED]);
    });

    it('accepts nothing while ClamAV is down, and says why', function (): void {
        scannerFinding(null, down: true);

        Livewire::actingAs(User::factory()->create())->test(Photo::class)
            ->set('photo', UploadedFile::fake()->image('me.jpg', 600, 800))
            ->call('save')
            ->assertHasErrors(['photo' => 'Files can’t be checked for viruses right now, so this one wasn’t accepted. Please try again in a moment.']);
    });

    it('takes a clean file as before', function (): void {
        scannerFinding(null);
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Photo::class)
            ->set('photo', UploadedFile::fake()->image('me.jpg', 600, 800))
            ->call('save')
            ->assertHasNoErrors();

        expect($user->careerProfile()->photo_path)->not->toBeNull();
    });
});
