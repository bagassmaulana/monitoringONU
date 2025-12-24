<?php

namespace App\Filament\Resources\GenieacsDevices\Pages;

use App\Filament\Resources\GenieacsDevices\GenieacsDeviceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGenieacsDevice extends EditRecord
{
    protected static string $resource = GenieacsDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
