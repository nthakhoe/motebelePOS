<?php

namespace App\Filament\Admin\Resources\LekukaReceipts\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LekukaReceiptsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('Local ID')
                    ->sortable(),

                TextColumn::make('sale_id')
                    ->label('Sale ID')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('device.device_id')
                    ->label('Lekuka Device')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('fiscal_day_no')
                    ->label('Fiscal Day')
                    ->sortable(),

                TextColumn::make('receipt_counter')
                    ->label('Counter')
                    ->sortable(),

                TextColumn::make('receipt_global_no')
                    ->label('Global No.')
                    ->sortable(),

                TextColumn::make('receipt_number')
                    ->label('Receipt No.')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'SUBMITTED' => 'success',
                        'PENDING' => 'warning',
                        'FAILED' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('submitted_at')
                    ->label('Submitted At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'PENDING' => 'Pending',
                        'SUBMITTED' => 'Submitted',
                        'FAILED' => 'Failed',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}