<?php

// LekukaReceiptInfolist.php
namespace App\Filament\Admin\Resources\LekukaReceipts\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class LekukaReceiptInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('id'),
            TextEntry::make('status'),
        ]);
    }
}
