<?php

namespace App\Filament\Resources\Foundations\Pages;

use App\Filament\Resources\Foundations\FoundationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageFoundations extends ManageRecords
{
    protected static string $resource = FoundationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
