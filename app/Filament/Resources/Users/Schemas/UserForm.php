<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()
                ->placeholder('Masukan Nama User'),
                TextInput::make('email')->required()
                ->placeholder('Masukan Email User'),
                TextInput::make('password')->required()->password()
                ->placeholder('Masukan Password User'),
            ]);
    }
}
