<?php

namespace App\Filament\Admin\Resources\LekukaDevices;

use App\Filament\Admin\Resources\LekukaDevices\Pages\CreateLekukaDevice;
use App\Filament\Admin\Resources\LekukaDevices\Pages\EditLekukaDevice;
use App\Filament\Admin\Resources\LekukaDevices\Pages\ListLekukaDevices;
use App\Filament\Admin\Resources\LekukaDevices\Pages\ViewLekukaDevice;
use App\Filament\Admin\Resources\LekukaDevices\Schemas\LekukaDeviceForm;
use App\Filament\Admin\Resources\LekukaDevices\Schemas\LekukaDeviceInfolist;
use App\Filament\Admin\Resources\LekukaDevices\Tables\LekukaDevicesTable;
use App\Models\LekukaDevice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LekukaDeviceResource extends Resource
{
    protected static ?string $model = LekukaDevice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return LekukaDeviceForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return LekukaDeviceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LekukaDevicesTable::configure($table);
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
            'index' => ListLekukaDevices::route('/'),
            'create' => CreateLekukaDevice::route('/create'),
            'view' => ViewLekukaDevice::route('/{record}'),
            'edit' => EditLekukaDevice::route('/{record}/edit'),
        ];
    }
}
