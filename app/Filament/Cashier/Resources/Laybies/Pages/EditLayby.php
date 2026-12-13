<?php

namespace App\Filament\Cashier\Resources\Laybies\Pages;

use App\Filament\Cashier\Resources\Laybies\LaybyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLayby extends EditRecord
{
    protected static string $resource = LaybyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
