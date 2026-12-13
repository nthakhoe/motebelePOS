<?php

namespace App\Filament\Admin\Resources\LekukaReceipts\Pages;

use App\Filament\Admin\Resources\LekukaReceipts\LekukaReceiptResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditLekukaReceipt extends EditRecord
{
    protected static string $resource = LekukaReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
