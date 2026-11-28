<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Quotation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class QuotationPdfController extends Controller
{
    public function __invoke(Request $request, int $quotation)
    {
        $user = $request->user();
        abort_unless($user && $user->company_id, 403);

        $document = Quotation::query()
            ->where('company_id', $user->company_id)
            ->with(['company', 'customer', 'creator', 'items.unit'])
            ->findOrFail($quotation);

        $pdf = Pdf::loadView('pdf.quotation', ['quotation' => $document])
            ->setPaper('a4', 'portrait');

        if ($request->boolean('download')) {
            return $pdf->download($document->quotation_number . '.pdf');
        }

        return $pdf->stream($document->quotation_number . '.pdf');
    }
}
