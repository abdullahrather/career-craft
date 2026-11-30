<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductUpdates\Pages;

use App\Filament\Resources\ProductUpdates\ProductUpdateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListProductUpdates extends ListRecords
{
    protected static string $resource = ProductUpdateResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
