<?php

namespace App\Filament\Cashier\Pages;

use Filament\Pages\Page;
use UnitEnum;
use BackedEnum;
use Illuminate\Support\Facades\Auth;

class QuotationRegister extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationLabel = 'Quotations';
    protected static ?string $title = 'Quotation Register';
    protected static ?string $slug = 'quotations';
    protected static UnitEnum|string|null $navigationGroup = 'Sales';
    protected static ?int $navigationSort = 31;

    protected string $view = 'filament.cashier.pages.quotation-register';

    public static function canAccess(): bool
    {
        return Auth::check() && (bool) Auth::user()?->company_id;
    }
}
