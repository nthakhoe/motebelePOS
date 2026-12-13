<?php

namespace App\Filament\Admin\Resources\LekukaDevices\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class LekukaDevicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('device_id')
                    ->label('Lekuka Device ID')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('company_id')
                    ->label('Company')
                    ->sortable(),

                TextColumn::make('branch_id')
                    ->label('Branch')
                    ->sortable(),

                TextColumn::make('serial_number')
                    ->label('Serial Number')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('device_model')
                    ->label('Model')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('device_model_version')
                    ->label('Model Version')
                    ->toggleable(),

                TextColumn::make('registered')
                    ->label('Registered')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No')
                    ->color(fn ($state) => $state ? 'success' : 'gray'),

                TextColumn::make('last_ping_at')
                    ->label('Last Ping')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                TernaryFilter::make('registered')
                    ->label('Registration Status'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}