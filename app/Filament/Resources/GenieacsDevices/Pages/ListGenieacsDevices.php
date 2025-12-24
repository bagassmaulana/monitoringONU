<?php

namespace App\Filament\Resources\GenieacsDevices\Pages;

use App\Filament\Resources\GenieacsDevices\GenieacsDeviceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGenieacsDevices extends ListRecords
{
    protected static string $resource = GenieacsDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
