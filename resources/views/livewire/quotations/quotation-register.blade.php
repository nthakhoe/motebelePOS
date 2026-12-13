<div class="quotation-register">
    <style>
        .quotation-register { color: var(--fi-color-text); }
        .qr-alert { padding: 12px 16px; border-radius: 9px; margin-bottom: 14px; font-size: 13px; }
        .qr-alert-success { color: #166534; background: #f0fdf4; border: 1px solid #bbf7d0; }
        .qr-alert-error { color: #991b1b; background: #fef2f2; border: 1px solid #fecaca; }
        .qr-summary-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 15px; margin-bottom: 20px; }
        .qr-card, .qr-toolbar, .qr-table-wrap { background: var(--fi-bg); border: 1px solid var(--fi-color-gray-200); border-radius: 12px; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
        .qr-card { padding: 17px 18px; }
        .qr-card-label { color: var(--fi-color-gray-500); font-size: 13px; }
        .qr-card-value { font-size: 25px; line-height: 1.25; font-weight: 700; margin-top: 7px; }
        .qr-card-sub { color: var(--fi-color-gray-500); font-size: 12px; margin-top: 5px; }
        .qr-toolbar { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; padding: 14px; margin-bottom: 16px; }
        .qr-control { min-height: 39px; border: 1px solid var(--fi-color-gray-300); border-radius: 8px; padding: 8px 11px; background: var(--fi-bg); color: var(--fi-color-text); font: inherit; font-size: 13px; }
        .qr-search { flex: 1 1 250px; min-width: 200px; }
        .qr-button { display: inline-flex; align-items: center; justify-content: center; border: 1px solid transparent; border-radius: 8px; padding: 9px 13px; font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; white-space: nowrap; }
        .qr-button-primary { background: var(--fi-primary-600, #d97706); color: white; }
        .qr-button-primary:hover { filter: brightness(.95); color: white; }
        .qr-table-wrap { overflow-x: auto; }
        .qr-table { width: 100%; min-width: 1080px; border-collapse: collapse; font-size: 13px; }
        .qr-table th { background: var(--fi-color-gray-50); color: var(--fi-color-gray-600); font-size: 11px; font-weight: 700; letter-spacing: .045em; text-transform: uppercase; text-align: left; padding: 13px 14px; white-space: nowrap; }
        .qr-table td { border-top: 1px solid var(--fi-color-gray-200); padding: 13px 14px; vertical-align: middle; }
        .qr-table tbody tr:hover { background: var(--fi-color-gray-50); }
        .qr-number { font-weight: 700; white-space: nowrap; }
        .qr-customer { font-weight: 600; }
        .qr-muted { color: var(--fi-color-gray-500); font-size: 11px; margin-top: 3px; }
        .qr-money { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; font-weight: 600; }
        .qr-status { display: inline-flex; align-items: center; border-radius: 999px; padding: 5px 9px; font-size: 11px; font-weight: 700; white-space: nowrap; }
        .qr-status-neutral { background: #f3f4f6; color: #374151; }
        .qr-status-pending { background: #fef3c7; color: #92400e; }
        .qr-status-approved { background: #dbeafe; color: #1e40af; }
        .qr-status-success { background: #dcfce7; color: #166534; }
        .qr-status-danger { background: #fee2e2; color: #991b1b; }
        .qr-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 9px; min-width: 235px; }
        .qr-link { background: none; border: 0; padding: 0; color: var(--fi-color-primary-600, #b45309); font: inherit; font-size: 12px; cursor: pointer; text-decoration: none; }
        .qr-link:hover { text-decoration: underline; }
        .qr-link-success { color: #15803d; }
        .qr-link-warning { color: #b45309; }
        .qr-empty { padding: 38px 15px !important; text-align: center; color: var(--fi-color-gray-500); }
        .qr-pagination { margin-top: 16px; }
        .qr-modal-backdrop { position: fixed !important; inset: 0 !important; z-index: 2147483000 !important; display: flex; align-items: center; justify-content: center; padding: 18px; background: rgba(0,0,0,.58); box-sizing: border-box; isolation: isolate; }
        .qr-modal { position: relative; z-index: 1; width: min(100%, 520px); max-width: 520px; max-height: calc(100vh - 36px); overflow-y: auto; box-sizing: border-box; padding: 23px; border: 1px solid #e5e7eb; border-radius: 13px; background: var(--fi-bg, #fff); color: var(--fi-color-text, #111827); box-shadow: 0 24px 70px rgba(0,0,0,.35); }
        .qr-modal h2 { font-size: 18px; font-weight: 700; margin: 0; }
        .qr-modal p { color: var(--fi-color-gray-500); font-size: 13px; margin-top: 7px; line-height: 1.5; }
        .qr-field { margin-top: 17px; }
        .qr-field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
        .qr-field input, .qr-field textarea { width: 100%; border: 1px solid var(--fi-color-gray-300); border-radius: 8px; padding: 9px 11px; background: var(--fi-bg); color: var(--fi-color-text); font: inherit; font-size: 13px; }
        .qr-field textarea { min-height: 85px; resize: vertical; }
        .qr-error { color: #dc2626; font-size: 11px; margin-top: 4px; }
        .qr-modal-actions { display: flex; justify-content: flex-end; gap: 9px; margin-top: 22px; }
        .qr-button-secondary { background: transparent; border-color: var(--fi-color-gray-300); color: var(--fi-color-text); }
        .qr-button-success { background: #16a34a; color: #fff; }
        @media (max-width: 1050px) { .qr-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 640px) {
            .qr-summary-grid { grid-template-columns: 1fr 1fr; gap: 9px; }
            .qr-card { padding: 13px; }
            .qr-card-value { font-size: 20px; }
            .qr-toolbar { align-items: stretch; }
            .qr-toolbar .qr-control, .qr-toolbar .qr-button { width: 100%; }
        }
        .dark .qr-card, .dark .qr-toolbar, .dark .qr-table-wrap { border-color: var(--fi-color-gray-700); }
        .dark .qr-table th, .dark .qr-table tbody tr:hover { background: var(--fi-color-gray-800); }
        .dark .qr-table td { border-color: var(--fi-color-gray-700); }
        .dark .qr-status-neutral { background: #374151; color: #e5e7eb; }
    </style>

    @if (session()->has('success'))
        <div class="qr-alert qr-alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->has('quotation'))
        <div class="qr-alert qr-alert-error">{{ $errors->first('quotation') }}</div>
    @endif

    <div class="qr-summary-grid">
        <div class="qr-card">
            <div class="qr-card-label">All quotations</div>
            <div class="qr-card-value">{{ number_format($summary['count']) }}</div>
            <div class="qr-card-sub">Total value: LSL {{ number_format($summary['value'], 2) }}</div>
        </div>
        <div class="qr-card">
            <div class="qr-card-label">Awaiting approval</div>
            <div class="qr-card-value">{{ number_format($summary['pending']) }}</div>
            <div class="qr-card-sub">Submitted for internal review</div>
        </div>
        <div class="qr-card">
            <div class="qr-card-label">Awaiting customer</div>
            <div class="qr-card-value">{{ number_format($summary['awaiting_customer']) }}</div>
            <div class="qr-card-sub">Approved or sent, not yet accepted</div>
        </div>
        <div class="qr-card">
            <div class="qr-card-label">Accepted quotations</div>
            <div class="qr-card-value">{{ number_format($summary['accepted']) }}</div>
            <div class="qr-card-sub">Value: LSL {{ number_format($summary['accepted_value'], 2) }}</div>
        </div>
    </div>

    <div class="qr-toolbar">
        <input type="search" wire:model.live.debounce.350ms="search" placeholder="Search quotation or customer..." class="qr-control qr-search">
        <select wire:model.live="statusFilter" class="qr-control">
            <option value="">All statuses</option>
            @foreach (['draft','pending_approval','approved','rejected','sent','accepted','converted','expired','cancelled'] as $status)
                <option value="{{ $status }}">{{ str($status)->replace('_', ' ')->title() }}</option>
            @endforeach
        </select>
        <input type="date" wire:model.live="dateFrom" aria-label="From date" class="qr-control">
        <input type="date" wire:model.live="dateTo" aria-label="To date" class="qr-control">
        <a href="{{ \App\Filament\Cashier\Pages\CreateQuotation::getUrl() }}" class="qr-button qr-button-primary">+ Create quotation</a>
    </div>

    <div class="qr-table-wrap">
        <table class="qr-table">
            <thead><tr>
                <th>Quotation</th><th>Customer</th><th>Date / Valid until</th>
                <th style="text-align:right">Total (LSL)</th><th>Created by</th><th>Status</th><th>Actions</th>
            </tr></thead>
            <tbody>
                @forelse ($quotations as $quotation)
                    @php
                        $customer = $quotation->customer;
                        $customerName = $customer?->business_name ?: trim(($customer?->first_name ?? '').' '.($customer?->last_name ?? ''));
                        $status = $quotation->status;
                        $isExpired = $quotation->valid_until && $quotation->valid_until->lt(today()) && in_array($status, ['approved', 'sent'], true);
                        $statusLabel = $isExpired ? 'Expired' : str($status)->replace('_', ' ')->title();
                        $statusClass = $isExpired || in_array($status, ['rejected','cancelled'], true) ? 'qr-status-danger'
                            : (in_array($status, ['accepted','converted'], true) ? 'qr-status-success'
                            : (in_array($status, ['approved','sent'], true) ? 'qr-status-approved'
                            : ($status === 'pending_approval' ? 'qr-status-pending' : 'qr-status-neutral')));
                    @endphp
                    <tr>
                        <td><div class="qr-number">{{ $quotation->quotation_number }}</div></td>
                        <td><div class="qr-customer">{{ $customerName ?: 'Customer' }}</div><div class="qr-muted">{{ $customer?->customer_code }}</div></td>
                        <td>{{ $quotation->quotation_date?->format('d/m/Y') }}<div class="qr-muted">Until {{ $quotation->valid_until?->format('d/m/Y') ?? '—' }}</div></td>
                        <td class="qr-money">{{ number_format((float)$quotation->total, 2) }}</td>
                        <td>{{ $quotation->creator?->name ?? '—' }}</td>
                        <td><span class="qr-status {{ $statusClass }}">{{ $statusLabel }}</span></td>
                        <td>
                            <div class="qr-actions">
                                <a target="_blank" href="{{ route('cashier.quotations.pdf', ['quotation' => $quotation->id]) }}" class="qr-link">Preview PDF</a>
                                <a href="{{ route('cashier.quotations.pdf', ['quotation' => $quotation->id, 'download' => 1]) }}" class="qr-link">Download</a>
                                @if ($quotation->status === 'approved')
                                    <button type="button" wire:click="markAsSent({{ $quotation->id }})" wire:confirm="Confirm that this quotation has been sent to the customer?" class="qr-link qr-link-warning">Mark sent</button>
                                @endif
                                @if (in_array($quotation->status, ['approved','sent'], true) && ! $isExpired)
                                    <button type="button" wire:click="openAcceptanceForm({{ $quotation->id }})" class="qr-link qr-link-success">Mark accepted</button>
                                @endif
                                @if ($quotation->status === 'accepted')
                                    @if ($quotation->converted_sale_id)
                                        <span class="qr-muted">Sale: {{ $quotation->convertedSale?->sale_number ?? ('#' . $quotation->converted_sale_id) }}</span>
                                    @else
                                        <button
                                            type="button"
                                            wire:click="convertAcceptedQuotation({{ $quotation->id }})"
                                            wire:confirm="Convert this accepted quotation into one draft sale? No stock will be deducted and no payment or Lekuka receipt will be created."
                                            class="qr-link qr-link-success"
                                        >Convert to Sale</button>
                                    @endif
                                @endif
                            </div>
                            @if ($quotation->status === 'accepted')
                                <div class="qr-muted">Accepted {{ $quotation->accepted_at?->format('d/m/Y H:i') }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="qr-empty">No quotations match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="qr-pagination">{{ $quotations->links() }}</div>

    @if ($showAcceptanceForm)
        <div class="qr-modal-backdrop">
            <div class="qr-modal">
                <h2>Record customer acceptance</h2>
                <p>Record the person who confirmed acceptance. This does not yet create a sale or deduct stock.</p>
                <div class="qr-field">
                    <label>Accepted by (customer representative)</label>
                    <input wire:model="acceptedByName" type="text" maxlength="255">
                    @error('acceptedByName') <div class="qr-error">{{ $message }}</div> @enderror
                </div>
                <div class="qr-field">
                    <label>Acceptance notes (optional)</label>
                    <textarea wire:model="acceptanceNotes"></textarea>
                    @error('acceptanceNotes') <div class="qr-error">{{ $message }}</div> @enderror
                </div>
                <div class="qr-modal-actions">
                    <button type="button" wire:click="cancelAcceptance" class="qr-button qr-button-secondary">Cancel</button>
                    <button type="button" wire:click="confirmAcceptance" wire:loading.attr="disabled" class="qr-button qr-button-success">Confirm acceptance</button>
                </div>
            </div>
        </div>
    @endif
</div>
