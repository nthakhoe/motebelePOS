<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Services\ReceiptPrinter;
use Illuminate\View\View;

class SaleReceiptController extends Controller
{
    public function __invoke(
        Sale $sale,
        ReceiptPrinter $printer
    ): View {
        $sale->load([
            'company',
            'branch',
            'cashier',
            'customer',
            'register',
            'items.product',
            'items.unit',
            'payments.paymentMethod',
            'lekukaReceipt.device',
        ]);

        // A successfully submitted Lekuka receipt must use the fiscal layout.
        if ($sale->lekukaReceipt?->status === 'SUBMITTED') {
            $receipt = $printer->build($sale);

            return view('receipts.thermal', compact('receipt'));
        }

        // Sales without a submitted Lekuka receipt use the ordinary layout.
        return view('cashier.sales.receipt', [
            'sale' => $sale,
        ]);
    }
}
