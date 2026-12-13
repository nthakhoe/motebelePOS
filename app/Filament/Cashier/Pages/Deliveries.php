<?php

namespace App\Filament\Cashier\Pages;

use Filament\Pages\Page;
use UnitEnum;
use BackedEnum;
use Illuminate\Support\Facades\Auth;

class Deliveries extends Page
{
    protected string $view = 'filament.cashier.pages.deliveries';
    protected static ?string $navigationLabel = 'Deliveries';
    protected static ?string $title = 'Delivery Notes';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';
    protected static UnitEnum|string|null $navigationGroup = 'Sales';
    protected static ?int $navigationSort = 35;

    public static function canAccess(): bool
    {
        return Auth::check() && filled(Auth::user()->company_id);
    }
}
