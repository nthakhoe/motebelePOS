<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\DeliveryNote;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class DeliveryNotePdfController extends Controller
{
    public function __invoke(DeliveryNote $deliveryNote, string $disposition = 'inline')
    {
        abort_unless(in_array($disposition, ['inline', 'download'], true), 404);

        $user = Auth::user();

        $note = DeliveryNote::query()
            ->with([
                'company',
                'branch',
                'sale.customer',
                'creator',
                'confirmer',
                'items.product',
                'items.saleItem.unit',
            ])
            ->where('company_id', $user->company_id)
            ->findOrFail($deliveryNote->id);

        $pdf = Pdf::loadView('pdf.delivery-note', [
            'deliveryNote' => $note,
            'company' => $note->company,
            'sale' => $note->sale,
            'customer' => $note->sale?->customer,
        ])->setPaper('a4', 'portrait');

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '-', $note->delivery_note_number) . '.pdf';

        return $disposition === 'download'
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }
}
