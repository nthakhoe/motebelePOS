<?php

namespace App\Filament\Admin\Resources\LekukaDevices\Pages;

use App\Filament\Admin\Resources\LekukaDevices\LekukaDeviceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLekukaDevices extends ListRecords
{
    protected static string $resource = LekukaDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
