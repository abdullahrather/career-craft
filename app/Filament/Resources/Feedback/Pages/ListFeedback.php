<?php

declare(strict_types=1);

namespace App\Filament\Resources\Feedback\Pages;

use App\Filament\Resources\Feedback\FeedbackResource;
use Filament\Resources\Pages\ListRecords;

final class ListFeedback extends ListRecords
{
    protected static string $resource = FeedbackResource::class;
}
