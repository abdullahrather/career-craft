<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductUpdates\Pages;

use App\Filament\Resources\ProductUpdates\ProductUpdateResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateProductUpdate extends CreateRecord
{
    protected static string $resource = ProductUpdateResource::class;
}
