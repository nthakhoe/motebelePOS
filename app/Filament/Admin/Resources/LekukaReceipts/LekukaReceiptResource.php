<?php

namespace App\Filament\Admin\Resources\LekukaReceipts;

use App\Filament\Admin\Resources\LekukaReceipts\Pages\CreateLekukaReceipt;
use App\Filament\Admin\Resources\LekukaReceipts\Pages\EditLekukaReceipt;
use App\Filament\Admin\Resources\LekukaReceipts\Pages\ListLekukaReceipts;
use App\Filament\Admin\Resources\LekukaReceipts\Pages\ViewLekukaReceipt;
use App\Filament\Admin\Resources\LekukaReceipts\Schemas\LekukaReceiptForm;
use App\Filament\Admin\Resources\LekukaReceipts\Schemas\LekukaReceiptInfolist;
use App\Filament\Admin\Resources\LekukaReceipts\Tables\LekukaReceiptsTable;
use App\Models\LekukaReceipt;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LekukaReceiptResource extends Resource
{
    protected static ?string $model = LekukaReceipt::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return LekukaReceiptForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return LekukaReceiptInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LekukaReceiptsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLekukaReceipts::route('/'),
            'view' => ViewLekukaReceipt::route('/{record}'),
        ];
    }
}
