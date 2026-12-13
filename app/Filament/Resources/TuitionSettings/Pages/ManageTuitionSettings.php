<?php

namespace App\Filament\Resources\TuitionSettings\Pages;

use App\Filament\Resources\TuitionSettings\TuitionSettingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTuitionSettings extends ManageRecords
{
    protected static string $resource = TuitionSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
