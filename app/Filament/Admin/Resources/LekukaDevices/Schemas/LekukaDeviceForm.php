<?php

namespace App\Filament\Admin\Resources\LekukaDevices\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LekukaDeviceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('company_id')
                    ->label('Company ID')
                    ->numeric()
                    ->required(),

                TextInput::make('branch_id')
                    ->label('Branch ID')
                    ->numeric()
                    ->required(),

                TextInput::make('device_id')
                    ->label('Lekuka Device ID')
                    ->numeric()
                    ->required()
                    ->unique(ignoreRecord: true),

                TextInput::make('activation_key')
                    ->label('Activation Key')
                    ->password()
                    ->revealable()
                    ->required(),

                TextInput::make('serial_number')
                    ->label('Serial Number'),

                TextInput::make('device_model')
                    ->label('Device Model'),

                TextInput::make('device_model_version')
                    ->label('Device Model Version'),

                Toggle::make('registered')
                    ->label('Registered')
                    ->default(false),

                TextInput::make('certificate_path')
                    ->label('Certificate Path')
                    ->disabled()
                    ->dehydrated(false),

                TextInput::make('private_key_path')
                    ->label('Private Key Path')
                    ->disabled()
                    ->dehydrated(false),

                TextInput::make('thumbprint')
                    ->label('Certificate Thumbprint')
                    ->disabled()
                    ->dehydrated(false),
            ]);
    }
}