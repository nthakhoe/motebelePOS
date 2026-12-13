<?php

namespace App\Filament\Cashier\Pages;

use App\Models\LekukaReceipt;
use Filament\Pages\Page;
use BackedEnum;
use UnitEnum;

class LekukaQrVerification extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';

    protected static ?string $navigationLabel = 'Lekuka QR Verification';

    protected static ?string $title = 'Lekuka QR Verification';

    protected string $view = 'filament.cashier.pages.lekuka-qr-verification';

    protected static UnitEnum|string|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 98;

    public function getViewData(): array
    {
        // Temporary, read-only verification page for the already-submitted Sale 343.
        $receipt = LekukaReceipt::query()
            ->with(['sale', 'device'])
            ->whereKey(38)
            ->where('sale_id', 343)
            ->where('status', 'SUBMITTED')
            ->firstOrFail();

        return [
            'receipt' => $receipt,
            'qrValue' => 'https://invoice.rsl.org.ls:8443/0000001180301120260000000030BADD3292D17575F2',
            'qrImage' => asset('images/lekuka-sale-343-qr.png'),
            'qrHash' => 'BADD3292D17575F2',
            'hashInput' => 'receiptDeviceSignature.signature (Base64 text)',
        ];
    }
}
