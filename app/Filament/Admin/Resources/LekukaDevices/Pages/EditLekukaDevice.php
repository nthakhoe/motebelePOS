<?php

namespace App\Filament\Admin\Resources\LekukaDevices\Pages;

use App\Filament\Admin\Resources\LekukaDevices\LekukaDeviceResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditLekukaDevice extends EditRecord
{
    protected static string $resource = LekukaDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
