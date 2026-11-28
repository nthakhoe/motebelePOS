<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $quotation->quotation_number }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; color: #20252b; font-size: 10px; }
        .header { width: 100%; border-bottom: 2px solid #d97706; padding-bottom: 14px; margin-bottom: 18px; }
        .header td { vertical-align: top; }
        .brand { font-size: 19px; font-weight: bold; color: #1f2937; }
        .muted { color: #68717d; line-height: 1.5; }
        .doc-title { text-align: right; font-size: 22px; font-weight: bold; color: #b45309; }
        .meta { width: 100%; margin: 16px 0; }
        .meta td { width: 50%; vertical-align: top; padding: 8px 0; }
        .label { color: #68717d; font-size: 9px; text-transform: uppercase; }
        .value { font-size: 11px; font-weight: bold; margin-top: 3px; }
        table.lines { width: 100%; border-collapse: collapse; margin-top: 14px; }
        .lines th { background: #f3f4f6; text-align: left; padding: 9px 7px; font-size: 9px; }
        .lines td { border-bottom: 1px solid #e5e7eb; padding: 8px 7px; }
        .right { text-align: right; }
        .totals { width: 42%; margin-left: auto; margin-top: 12px; border-collapse: collapse; }
        .totals td { padding: 5px 7px; }
        .grand { border-top: 2px solid #374151; font-size: 13px; font-weight: bold; }
        .notes { margin-top: 22px; line-height: 1.5; }
        .footer { position: fixed; bottom: -12px; left: 0; right: 0; text-align: center; color: #9ca3af; font-size: 8px; }
    </style>
</head>
<body>
    @php
        $company = $quotation->company;
        $customer = $quotation->customer;
        $customerName = $customer?->business_name ?: trim(($customer?->first_name ?? '').' '.($customer?->last_name ?? ''));
    @endphp
    <table class="header">
        <tr>
            <td>
                <div class="brand">{{ $company?->trading_name ?: $company?->company_name ?: 'Business' }}</div>
                <div class="muted">
                    {{ $company?->physical_address }}<br>
                    {{ $company?->city }}{{ $company?->district ? ', '.$company->district : '' }}{{ $company?->country ? ', '.$company->country : '' }}<br>
                    {{ $company?->phone }}{{ $company?->mobile ? ' / '.$company->mobile : '' }}<br>
                    {{ $company?->email }}{{ $company?->website ? ' | '.$company->website : '' }}<br>
                    @if($company?->tax_number) Tax No: {{ $company->tax_number }} @endif
                </div>
            </td>
            <td class="doc-title">QUOTATION<br><span style="font-size:11px;color:#374151">{{ $quotation->quotation_number }}</span></td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td>
                <div class="label">Prepared for</div>
                <div class="value">{{ $customerName ?: 'Customer' }}</div>
                <div class="muted">
                    {{ $customer?->physical_address }}<br>
                    {{ $customer?->city }}{{ $customer?->district ? ', '.$customer->district : '' }}{{ $customer?->country ? ', '.$customer->country : '' }}<br>
                    {{ $customer?->phone }}<br>
                    {{ $customer?->email }}
                    @if($customer?->tax_number)<br>Tax No: {{ $customer->tax_number }}@endif
                </div>
            </td>
            <td>
                <div class="label">Quotation date</div><div class="value">{{ $quotation->quotation_date?->format('d/m/Y') }}</div>
                <div class="label" style="margin-top:10px">Valid until</div><div class="value">{{ $quotation->valid_until?->format('d/m/Y') ?: 'As agreed' }}</div>
                <div class="label" style="margin-top:10px">Prepared by</div><div class="value">{{ $quotation->creator?->name ?: 'Sales team' }}</div>
            </td>
        </tr>
    </table>

    @if($quotation->customer_notes)
        <div class="notes"><strong>Message to customer</strong><br>{{ $quotation->customer_notes }}</div>
    @endif

    <table class="lines">
        <thead><tr>
            <th style="width:5%">#</th><th>Description</th>
            <th class="right" style="width:12%">Qty</th>
            <th class="right" style="width:16%">Unit price</th>
            <th class="right" style="width:16%">Discount</th>
            <th class="right" style="width:18%">Line total</th>
        </tr></thead>
        <tbody>
            @foreach($quotation->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="right">{{ number_format((float)$item->quantity, 3) }} </td>
                    <td class="right">{{ number_format((float)$item->unit_price, 2) }}</td>
                    <td class="right">{{ number_format((float)$item->discount, 2) }}</td>
                    <td class="right">{{ number_format((float)$item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="right">LSL {{ number_format((float)$quotation->subtotal, 2) }}</td></tr>
        <tr><td>Discount</td><td class="right">LSL {{ number_format((float)$quotation->discount, 2) }}</td></tr>
        <tr><td>Tax</td><td class="right">LSL {{ number_format((float)$quotation->tax, 2) }}</td></tr>
        <tr class="grand"><td>Total</td><td class="right">LSL {{ number_format((float)$quotation->total, 2) }}</td></tr>
    </table>

    @if($quotation->terms_and_conditions)
        <div class="notes"><strong>Terms and conditions</strong><br>{!! nl2br(e($quotation->terms_and_conditions)) !!}</div>
    @endif

    <div class="footer">{{ $company?->trading_name ?: $company?->company_name }} | {{ $quotation->quotation_number }}</div>
</body>
</html>
