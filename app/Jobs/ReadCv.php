<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Ai\Agents\CvReader;
use App\Ai\AiRunner;
use App\Import\ProfileDraft;
use App\Models\ProfileImport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Laravel\Ai\Files\Base64Document;
use Laravel\Ai\Files\Base64Image;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Throwable;

/**
 * Has the AI read an uploaded CV, then keeps what it found for the person to confirm.
 * The CV's text, or the file of a scan, is deleted either way.
 */
#[DeleteWhenMissingModels]
final class ReadCv implements ShouldQueue
{
    use Queueable;

    /** A second try rarely helps a model that has failed once; the person can upload again. */
    public int $tries = 1;

    /** Room for three tries at the longest AI timeout the admin can set (180 seconds). */
    public int $timeout = 600;

    public function __construct(public ProfileImport $import) {}

    public function handle(AiRunner $ai): void
    {
        $import = $this->import;
        $response = $import->file === null
            ? $ai->prompt(new CvReader, "CV text:\n\n".$import->text, $import->profile->user, 'cv_import')
            : $ai->prompt(new CvReader, 'The CV is the attached file.', $import->profile->user, 'cv_import', [
                str_starts_with((string) $import->file_type, 'image/')
                    ? new Base64Image($import->file, $import->file_type)
                    : new Base64Document($import->file, $import->file_type),
            ]);

        $import->update([
            'status' => ProfileImport::READY,
            'data' => ProfileDraft::normalise($response instanceof StructuredAgentResponse ? $response->toArray() : []),
            'text' => null,
            'file' => null,
            'file_type' => null,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->import->update(['status' => ProfileImport::FAILED, 'text' => null, 'file' => null, 'file_type' => null]);
    }
}
