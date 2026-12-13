<?php

namespace App\Filament\Admin\Resources\LekukaDevices\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class LekukaDeviceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('Local ID'),

                TextEntry::make('company_id')
                    ->label('Company ID'),

                TextEntry::make('branch_id')
                    ->label('Branch ID'),

                TextEntry::make('device_id')
                    ->label('Lekuka Device ID'),

                TextEntry::make('serial_number')
                    ->label('Serial Number')
                    ->placeholder('—'),

                TextEntry::make('device_model')
                    ->label('Device Model')
                    ->placeholder('—'),

                TextEntry::make('device_model_version')
                    ->label('Device Model Version')
                    ->placeholder('—'),

                TextEntry::make('registered')
                    ->label('Registered')
                    ->badge(),

                TextEntry::make('registered_at')
                    ->label('Registered At')
                    ->dateTime()
                    ->placeholder('—'),

                TextEntry::make('last_ping_at')
                    ->label('Last Ping')
                    ->dateTime()
                    ->placeholder('—'),

                TextEntry::make('certificate_path')
                    ->label('Certificate Path')
                    ->placeholder('—'),

                TextEntry::make('thumbprint')
                    ->label('Certificate Thumbprint')
                    ->placeholder('—'),
            ]);
    }
}