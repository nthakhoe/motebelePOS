<?php

namespace App\Filament\Cashier\Resources\Laybies\Pages;

use App\Filament\Cashier\Resources\Laybies\LaybyResource;
use Filament\Resources\Pages\ListRecords;

class ListLaybies extends ListRecords
{
    protected static string $resource = LaybyResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}