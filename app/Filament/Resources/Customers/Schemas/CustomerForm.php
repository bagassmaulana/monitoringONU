<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\GenieacsDevice;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make("name")
                ->placeholder("Masukan Nama Customer")
                ->required(),

          Select::make("device_id")
                    ->label('Link Device')
                    ->placeholder('Pilih Serial Number')
                    ->relationship('device', 'serial_number')
                    ->options(function ($record) {
                        // Tampilkan yang belum punya customer atau milik sendiri (saat edit)
                        return GenieacsDevice::query()
                            ->whereDoesntHave('customer')
                            ->orWhere('id', optional($record)->device_id)
                            ->pluck('serial_number', 'id');
                    })
                    ->searchable()
                    ->preload(),

                TextInput::make("email")
                ->placeholder("Masukan Email")
                ->email()
                ->required(),

                TextInput::make("no_telepon")
                ->placeholder("Masukan Nomor Telepon")
                ->integer()
                ->required(),

                TextInput::make("alamat")
                ->placeholder("Masukan Alamat Customer")
                ->required(),
                
                Select::make("paket")
                ->placeholder("Masukan Paket Customer")
                ->options([
                    '10 Mbps'=> '10 Mbps',
                    '20 Mbps'=> '20 Mbps',
                    '30 Mbps'=> '30 Mbps',
                ])
                ->required(),

                Select::make("status")
                ->placeholder("Pilih Status Customer")
                ->options([
                'online'=> 'Online',
                'offline'=> 'Offline',
                ])
                ->required(),
                

            ]);
    }
}
