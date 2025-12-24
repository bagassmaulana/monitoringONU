<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Models\Customer;
use App\Models\GenieacsDevice;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make("name"),

                TextColumn::make('device_id')
                    ->label('Device SN')
                    ->placeholder('Belum ada device')
                    ->badge()
                    ->color('success'),

                TextColumn::make("email"),
                TextColumn::make("no_telepon"),
                TextColumn::make("alamat"),
                TextColumn::make("paket"),
                TextColumn::make("status"),
            ])
            // ->filters([
            //     TrashedFilter::make(),
            
            ->actions([
            // Tombol Assign Device tetap bisa digunakan dengan logika API yang sama
            Action::make('assign_device')
                ->form([
                    Select::make('device_id')
                        ->options(function() {
                             // Gunakan logika fetch API yang sama seperti di Form tadi
                        })->required()
                ])
                ->action(fn (Customer $record, array $data) => $record->update($data)),
                
            ])

            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
