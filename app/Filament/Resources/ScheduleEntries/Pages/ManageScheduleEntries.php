<?php

namespace App\Filament\Resources\ScheduleEntries\Pages;

use App\Filament\Resources\ScheduleEntries\ScheduleEntryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageScheduleEntries extends ManageRecords
{
    protected static string $resource = ScheduleEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
