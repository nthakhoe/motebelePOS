<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Delivery Note {{ $deliveryNote->delivery_note_number }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 10px; line-height: 1.45; }
        .topline { height: 6px; background: #166534; margin-bottom: 22px; }
        .header { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
        .header td { vertical-align: top; }
        .brand { font-size: 19px; font-weight: bold; color: #14532d; }
        .muted { color: #64748b; }
        .doc-title { text-align: right; font-size: 22px; font-weight: bold; color: #111827; }
        .doc-number { text-align: right; font-size: 11px; margin-top: 4px; }
        .status { display: inline-block; padding: 4px 9px; border-radius: 10px; font-size: 9px; font-weight: bold; text-transform: uppercase; background: #fef3c7; color: #92400e; }
        .status.confirmed { background: #dcfce7; color: #166534; }
        .status.cancelled { background: #fee2e2; color: #991b1b; }
        .section-title { font-size: 9px; font-weight: bold; color: #475569; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 6px; }
        .info { width: 100%; border-collapse: collapse; margin: 10px 0 20px; }
        .info td { width: 50%; vertical-align: top; padding: 10px; border: 1px solid #e2e8f0; }
        .info strong { color: #111827; }
        table.lines { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .lines th { text-align: left; background: #f1f5f9; color: #334155; padding: 9px 7px; font-size: 8px; text-transform: uppercase; border-bottom: 1px solid #cbd5e1; }
        .lines td { padding: 9px 7px; border-bottom: 1px solid #e2e8f0; }
        .right { text-align: right; }
        .notes { margin-top: 18px; padding: 10px; background: #f8fafc; border: 1px solid #e2e8f0; }
        .signatures { width: 100%; margin-top: 48px; border-collapse: collapse; }
        .signatures td { width: 50%; padding: 0 20px 0 0; vertical-align: bottom; }
        .line { border-top: 1px solid #64748b; padding-top: 6px; margin-top: 28px; }
        .footer { position: fixed; bottom: -12px; left: 0; right: 0; text-align: center; color: #94a3b8; font-size: 8px; }
    </style>
</head>
<body>
    <div class="topline"></div>
    <table class="header">
        <tr>
            <td>
                <div class="brand">{{ $company?->trading_name ?? $company?->company_name ?? config('app.name') }}</div>
                @if($company?->physical_address)<div>{{ $company->physical_address }}</div>@endif
                @if($company?->phone)<div>Tel: {{ $company->phone }}</div>@endif
                @if($company?->email)<div>{{ $company->email }}</div>@endif
                @if($company?->tax_number)<div>Tax No: {{ $company->tax_number }}</div>@endif
            </td>
            <td>
                <div class="doc-title">DELIVERY NOTE</div>
                <div class="doc-number"><strong>{{ $deliveryNote->delivery_note_number }}</strong></div>
                <div class="doc-number muted">Sale: {{ $sale?->sale_number }}</div>
                <div class="doc-number"><span class="status {{ $deliveryNote->status }}">{{ $deliveryNote->status }}</span></div>
            </td>
        </tr>
    </table>

    <table class="info">
        <tr>
            <td>
                <div class="section-title">Deliver to</div>
                <strong>{{ $customer?->business_name ?: trim(($customer?->first_name ?? '').' '.($customer?->last_name ?? '')) ?: 'Customer' }}</strong><br>
                @if($deliveryNote->recipient_name)Attn: {{ $deliveryNote->recipient_name }}<br>@endif
                @if($deliveryNote->delivery_address){{ $deliveryNote->delivery_address }}<br>@endif
                @if($deliveryNote->recipient_phone)Tel: {{ $deliveryNote->recipient_phone }}@elseif($customer?->phone)Tel: {{ $customer->phone }}@endif
            </td>
            <td>
                <div class="section-title">Delivery details</div>
                Delivery date: <strong>{{ $deliveryNote->delivery_date?->format('d/m/Y') }}</strong><br>
                Prepared by: {{ $deliveryNote->creator?->name ?? '—' }}<br>
                @if($deliveryNote->confirmed_at)
                    Confirmed at: {{ $deliveryNote->confirmed_at->format('d/m/Y H:i') }}<br>
                    Confirmed by: {{ $deliveryNote->confirmer?->name ?? '—' }}
                @else
                    Confirmation: Pending
                @endif
            </td>
        </tr>
    </table>

    <div class="section-title">Items delivered / scheduled for delivery</div>
    <table class="lines">
        <thead><tr><th style="width:7%">#</th><th>Product / Description</th><th style="width:16%">SKU</th><th class="right" style="width:18%">Quantity</th><th style="width:14%">Unit</th></tr></thead>
        <tbody>
        @forelse($deliveryNote->items as $index => $line)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $line->product?->product_name ?? 'Product' }}</td>
                <td>{{ $line->product?->sku ?? '—' }}</td>
                <td class="right">{{ number_format((float) $line->quantity, 3) }}</td>
                <td>{{ $line->saleItem?->unit?->name ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">No delivery lines recorded.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if($deliveryNote->notes)
        <div class="notes"><strong>Notes:</strong><br>{{ $deliveryNote->notes }}</div>
    @endif

    <table class="signatures">
        <tr>
            <td><div class="line">Prepared by / Signature</div></td>
            <td><div class="line">Received by / Signature</div></td>
        </tr>
    </table>
    <div class="footer">This document records the quantities on this delivery note. It is not an invoice or proof of payment.</div>
</body>
</html>
