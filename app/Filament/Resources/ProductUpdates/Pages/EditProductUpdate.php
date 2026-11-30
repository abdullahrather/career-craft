<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductUpdates\Pages;

use App\Filament\Resources\ProductUpdates\ProductUpdateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditProductUpdate extends EditRecord
{
    protected static string $resource = ProductUpdateResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
