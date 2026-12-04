<?php

declare(strict_types=1);

namespace App\Account;

use App\Models\Application;
use App\Models\ApplicationEmail;
use App\Models\ProfileImport;
use App\Models\ReceivedEmail;
use Illuminate\Support\Facades\Storage;

/**
 * How long CareerCraft keeps what it holds only as a record: emails to and from employers,
 * the copies of the CV and letter sent with an application, and CV or LinkedIn import drafts.
 * The person's own profile, CVs and letters stay until they delete them.
 */
final class Retention
{
    public const int EMAIL_MONTHS = 12;

    public const int DOCUMENT_MONTHS = 12;

    public const int IMPORT_DAYS = 30;

    /**
     * Deletes what's past its time, run daily.
     *
     * @return array{emails: int, documents: int, imports: int} How many emails, applications' document copies and import drafts went.
     */
    public static function prune(): array
    {
        $emails = ReceivedEmail::query()->where('received_at', '<', now()->subMonths(self::EMAIL_MONTHS))->toBase()->delete()
            + ApplicationEmail::query()->where('created_at', '<', now()->subMonths(self::EMAIL_MONTHS))->toBase()->delete();

        $documents = 0;
        Application::query()
            ->where('created_at', '<', now()->subMonths(self::DOCUMENT_MONTHS))
            ->where(fn ($query) => $query->whereNotNull('cv_path')->orWhereNotNull('letter_path'))
            // By id, not by page: each row leaves the filter once its paths are cleared.
            ->eachById(function (Application $application) use (&$documents): void {
                Storage::disk('local')->deleteDirectory(Application::directory($application->id));
                // The names stay, so the application still says which CV and letter went.
                $application->forceFill(['cv_path' => null, 'letter_path' => null])->save();
                $documents++;
            });

        $imports = ProfileImport::query()->where('created_at', '<', now()->subDays(self::IMPORT_DAYS))->toBase()->delete();

        return ['emails' => $emails, 'documents' => $documents, 'imports' => $imports];
    }
}
