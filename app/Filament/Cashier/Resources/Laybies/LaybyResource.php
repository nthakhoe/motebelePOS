<?php

namespace App\Filament\Cashier\Resources\Laybies;

use App\Filament\Cashier\Resources\Laybies\Pages\ListLaybies;
use App\Filament\Cashier\Resources\Laybies\Pages\ViewLayby;
use App\Models\Sale;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions\ViewAction;

class LaybyResource extends Resource
{
    protected static ?string $model = Sale::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedShoppingBag;

    protected static ?string $navigationLabel = 'Lay-by Management';

    protected static UnitEnum|string|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 8;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    /**
     * Only show lay-bys belonging to the cashier's
     * company and assigned branch.
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()
            ->where('sale_type', 'layby')
            ->where('company_id', $user->company_id)
            ->where('branch_id', $user->branch_id);
    }

    public static function table(Table $table): Table
    {
        return $table

            ->modifyQueryUsing(fn (Builder $query) =>
                $query->with([
                    'customer',
                    'cashier',
                    'items',
                    'payments.paymentMethod',
                ])->withCount('items')
                  ->latest('created_at')
            )

            ->columns([

                Tables\Columns\TextColumn::make('sale_number')
                    ->label('Lay-by Reference')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date Created')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('customer.first_name')
                    ->label('Customer')
                    ->default('Unknown Customer')
                    ->searchable(),

                Tables\Columns\TextColumn::make('items_count')
                    ->label('Items')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('total')
                    ->label('Sale Total')
                    ->money('LSL')
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('amount_paid')
                    ->label('Amount Paid')
                    ->money('LSL')
                    ->sortable()
                    ->color('success'),

                Tables\Columns\TextColumn::make('balance')
                    ->label('Outstanding')
                    ->state(fn (Sale $record): float =>
                        max(
                            0,
                            (float) $record->total -
                            (float) $record->amount_paid
                        )
                    )
                    ->money('LSL')
                    ->weight('bold')
                    ->color(fn (Sale $record): string =>
                        $record->balance <= 0 ? 'success' : 'warning'
                    ),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string =>
                        match ($state) {
                            'draft' => 'Active',
                            'completed' => 'Fully Paid',
                            'cancelled' => 'Cancelled',
                            default => ucfirst($state ?? 'Unknown'),
                        }
                    )
                    ->color(fn (?string $state): string =>
                        match ($state) {
                            'draft' => 'warning',
                            'completed' => 'success',
                            'cancelled' => 'danger',
                            default => 'gray',
                        }
                    ),

            ])

            ->filters([

                Tables\Filters\SelectFilter::make('status')
                    ->label('Lay-by Status')
                    ->options([
                        'draft' => 'Active',
                        'completed' => 'Fully Paid',
                        'cancelled' => 'Cancelled',
                    ]),

                Tables\Filters\Filter::make('created_at')
                    ->label('Creation Date')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('from')
                            ->label('From'),

                        \Filament\Forms\Components\DatePicker::make('until')
                            ->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $query, $date) =>
                                    $query->whereDate('created_at', '>=', $date)
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $query, $date) =>
                                    $query->whereDate('created_at', '<=', $date)
                            );
                    }),

            ])

            ->actions([
                ViewAction::make()
                    ->label('View Details')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Sale $record): string =>
                        static::getUrl('view', ['record' => $record])
                    ),
            ])

            ->bulkActions([])

            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLaybies::route('/'),
            'view' => ViewLayby::route('/{record}'),
        ];
    }
}