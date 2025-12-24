<?php

namespace App\Filament\Resources\GenieacsDevices\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GenieacsDeviceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('serialNumber'),
                TextInput::make('softwareVersion'),
            ]);
    }
}
