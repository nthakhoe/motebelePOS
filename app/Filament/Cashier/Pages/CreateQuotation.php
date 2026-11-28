<?php

namespace App\Filament\Cashier\Pages;

use Filament\Pages\Page;
use UnitEnum;
use BackedEnum;
use Illuminate\Support\Facades\Auth;

class CreateQuotation extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Create Quotation';

    protected static ?string $title = 'Create Quotation';

    protected static ?string $slug = 'quotations/create';

    protected static UnitEnum|string|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 30;

    protected string $view = 'filament.cashier.pages.create-quotation';

    public static function canAccess(): bool
    {
        return Auth::check() && (bool) Auth::user()?->company_id;
    }
}
