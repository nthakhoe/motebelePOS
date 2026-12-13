<div class="dn-page">
    <style>
        .dn-page{position:relative;overflow:visible;color:var(--fi-color-text,#111827);width:100%;font-size:14px}
        .dn-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:0 0 16px}
        .dn-toolbar-filters{display:flex;align-items:center;gap:9px;flex:1;min-width:260px;flex-wrap:wrap}
        .dn-input,.dn-select,.dn-textarea{box-sizing:border-box;width:100%;min-height:38px;border:1px solid #cbd5e1;border-radius:8px;padding:8px 11px;background:var(--fi-color-gray-50,#fff);color:var(--fi-color-text,#111827);font:inherit;font-size:13px}
        .dn-input:focus,.dn-select:focus,.dn-textarea:focus{outline:2px solid var(--fi-color-primary-500,#2563eb);outline-offset:1px;border-color:transparent}
        .dn-btn{appearance:none!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;gap:6px!important;min-height:34px!important;padding:7px 10px!important;border:1px solid transparent!important;border-radius:7px!important;background:#166534!important;color:#fff!important;font-size:12px!important;font-weight:700!important;line-height:1.2!important;text-decoration:none!important;white-space:nowrap!important;visibility:visible!important;opacity:1!important;cursor:pointer!important;box-shadow:0 1px 3px rgba(15,23,42,.10)!important}
        .dn-btn:hover{background:#14532d!important}
        .dn-btn:disabled{opacity:.55!important;cursor:not-allowed!important}
        .dn-btn-secondary{background:#f1f5f9!important;color:#334155!important;border-color:#cbd5e1!important;box-shadow:none!important}
        .dn-btn-secondary:hover{background:#e2e8f0!important}
        .dn-btn-outline{background:#fff!important;color:#166534!important;border-color:#bbd7c4!important;box-shadow:none!important}
        .dn-btn-outline:hover{background:#f0fdf4!important}
        .dn-table-wrap{width:100%;overflow-x:auto;border:1px solid var(--fi-color-gray-200,#e5e7eb);border-radius:11px;background:var(--fi-color-bg,#fff);box-shadow:0 1px 5px rgba(15,23,42,.035)}
        .dn-table{width:100%;min-width:980px;table-layout:fixed;border-collapse:separate;border-spacing:0}
        .dn-table th,.dn-table td{padding:10px 11px;text-align:left;border-bottom:1px solid var(--fi-color-gray-200,#e5e7eb);vertical-align:middle;font-size:12px;line-height:1.4;overflow-wrap:anywhere}
        .dn-table th{background:var(--fi-color-gray-50,#f8fafc);font-size:10px;font-weight:800;letter-spacing:.055em;text-transform:uppercase;color:var(--fi-color-gray-600,#475569)}
        .dn-table tbody tr:last-child td{border-bottom:0}
        .dn-table tbody tr:hover{background:rgba(148,163,184,.055)}
        .dn-table th:nth-child(1){width:15%}.dn-table th:nth-child(2){width:15%}.dn-table th:nth-child(3){width:17%}.dn-table th:nth-child(4){width:11%}.dn-table th:nth-child(5){width:6%}.dn-table th:nth-child(6){width:9%}.dn-table th:nth-child(7){width:27%}
        .dn-note-number{font-weight:750;color:var(--fi-color-text,#111827)}
        .dn-actions-cell{display:flex;align-items:center;justify-content:flex-start;gap:5px;flex-wrap:wrap}
        .dn-status{display:inline-flex;align-items:center;border-radius:999px;padding:4px 8px;font-size:10px;font-weight:750;text-transform:capitalize;white-space:nowrap}
        .dn-status-draft{background:#fef3c7;color:#92400e}.dn-status-confirmed{background:#dcfce7;color:#166534}.dn-status-cancelled{background:#fee2e2;color:#991b1b}
        .dn-muted{color:var(--fi-color-gray-500,#64748b);font-size:11px}
        .dn-modal-backdrop{position:fixed!important;inset:0!important;z-index:2147483000!important;display:flex!important;align-items:center!important;justify-content:center!important;padding:20px!important;background:rgba(15,23,42,.68)!important;box-sizing:border-box!important;isolation:isolate!important}
        .dn-modal-card{position:relative!important;z-index:1!important;width:min(940px,100%)!important;max-height:calc(100vh - 40px)!important;overflow-y:auto!important;overscroll-behavior:contain!important;padding:25px!important;border:1px solid #e2e8f0!important;border-radius:16px!important;background:var(--fi-color-bg,#fff)!important;color:var(--fi-color-text,#111827)!important;box-shadow:0 25px 80px rgba(0,0,0,.4)!important;box-sizing:border-box!important}
        .dn-modal-heading{font-size:21px;font-weight:800;line-height:1.25;margin:0 0 6px}.dn-modal-intro{margin:0;color:var(--fi-color-gray-500,#64748b);font-size:12px;line-height:1.5}
        .dn-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:18px}.dn-field{min-width:0}.dn-field label{display:block;margin:0 0 6px;font-size:12px;font-weight:700;color:var(--fi-color-text,#111827)}.dn-field-full{grid-column:1/-1}
        .dn-items-table{width:100%;min-width:700px;border-collapse:collapse}.dn-items-table th,.dn-items-table td{padding:9px;border-bottom:1px solid #e5e7eb;text-align:left;font-size:12px}.dn-items-table th{background:#f8fafc;font-size:10px;text-transform:uppercase;letter-spacing:.04em}.dn-items-table input{min-width:95px}
        .dn-actions{display:flex;justify-content:flex-end;align-items:center;gap:9px;flex-wrap:wrap;margin-top:20px;padding-top:15px;border-top:1px solid #e5e7eb}
        .dn-error{color:#b91c1c;font-size:11px;margin-top:5px}
        @media(max-width:760px){.dn-toolbar{align-items:stretch}.dn-toolbar-filters{min-width:100%}.dn-toolbar>.dn-btn{width:100%}.dn-grid{grid-template-columns:1fr}.dn-field-full{grid-column:auto}.dn-modal-backdrop{padding:10px!important;align-items:flex-start!important}.dn-modal-card{max-height:calc(100vh - 20px)!important;padding:17px!important;margin:auto 0}.dn-modal-heading{font-size:18px}.dn-table{min-width:980px}}
    </style>

    <div class="dn-toolbar">
        <div class="dn-toolbar-filters">
            <input class="dn-input" style="max-width:340px" type="search" placeholder="Search delivery note or sale number..." wire:model.live.debounce.350ms="search">
            <select class="dn-select" style="max-width:190px" wire:model.live="statusFilter">
                <option value="">All statuses</option><option value="draft">Draft</option><option value="confirmed">Confirmed</option><option value="cancelled">Cancelled</option>
            </select>
        </div>
        <button type="button" class="dn-btn" wire:click="startCreate">＋ Create delivery note</button>
    </div>

    <div class="dn-table-wrap">
        <table class="dn-table">
            <thead>
                <tr>
                    <th>Delivery note</th><th>Sale</th><th>Customer</th><th>Delivery date</th><th>Items</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deliveryNotes as $note)
                    <tr>
                        <td><span class="dn-note-number">{{ $note->delivery_note_number }}</span></td>
                        <td>{{ $note->sale?->sale_number ?? '—' }}</td>
                        <td>{{ $note->sale?->customer?->business_name ?? trim(($note->sale?->customer?->first_name ?? '').' '.($note->sale?->customer?->last_name ?? '')) ?: 'Walk-in customer' }}</td>
                        <td>{{ $note->delivery_date?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $note->items->count() }}</td>
                        <td><span class="dn-status dn-status-{{ $note->status }}">{{ $note->status }}</span></td>
                        <td>
                            <div class="dn-actions-cell">
                                <a class="dn-btn dn-btn-outline" href="{{ route('cashier.deliveries.pdf', ['deliveryNote' => $note->id, 'disposition' => 'inline']) }}" target="_blank" rel="noopener">Preview PDF</a>
                                <a class="dn-btn dn-btn-secondary" href="{{ route('cashier.deliveries.pdf', ['deliveryNote' => $note->id, 'disposition' => 'download']) }}">Download</a>
                                @if($note->status === 'draft')
                                    <button type="button" class="dn-btn" wire:click="confirmDelivery({{ $note->id }})" wire:confirm="Confirm this delivery? Stock will be deducted for tracked products.">Confirm</button>
                                @elseif($note->confirmed_at)
                                    <span class="dn-muted">Confirmed {{ $note->confirmed_at->format('d/m/Y H:i') }}</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="dn-muted" style="text-align:center;padding:28px">No delivery notes found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($showCreate)
        <div class="dn-modal-backdrop" wire:keydown.escape="$set('showCreate', false)">
            <section class="dn-modal-card" role="dialog" aria-modal="true" aria-labelledby="dn-create-title">
                <h2 id="dn-create-title" class="dn-modal-heading">Create delivery note</h2>
                <p class="dn-modal-intro">Choose a quotation-converted sale and enter only the quantities being delivered now. Stock is not changed until delivery confirmation.</p>
                <div class="dn-grid">
                    <div class="dn-field dn-field-full"><label>Sale *</label><select class="dn-select" wire:model.live="saleId"><option value="">Select sale</option>@foreach($eligibleSales as $sale)<option value="{{ $sale->id }}">{{ $sale->sale_number }} — {{ $sale->customer?->business_name ?? $sale->customer?->first_name ?? 'Customer' }} — LSL {{ number_format((float)$sale->total,2) }}</option>@endforeach</select>@error('saleId')<div class="dn-error">{{ $message }}</div>@enderror</div>
                    <div class="dn-field"><label>Delivery date *</label><input class="dn-input" type="date" wire:model="deliveryDate">@error('deliveryDate')<div class="dn-error">{{ $message }}</div>@enderror</div>
                    <div class="dn-field"><label>Recipient name</label><input class="dn-input" wire:model="recipientName"></div>
                    <div class="dn-field"><label>Recipient phone</label><input class="dn-input" wire:model="recipientPhone"></div>
                    <div class="dn-field dn-field-full"><label>Delivery address</label><textarea class="dn-textarea" rows="2" wire:model="deliveryAddress"></textarea></div>
                    @if($selectedSale)
                        <div class="dn-field dn-field-full"><label>Items and quantities to deliver</label><div class="dn-table-wrap"><table class="dn-items-table"><thead><tr><th>Product</th><th>Ordered</th><th>Previously delivered</th><th>Outstanding</th><th>Deliver now</th></tr></thead><tbody>
                            @foreach($selectedSale->items as $item)
                                @php $done=(float)\App\Models\DeliveryNoteItem::where('sale_item_id',$item->id)->whereHas('deliveryNote',fn($q)=>$q->where('status','confirmed'))->sum('quantity'); $remaining=max(0,(float)$item->quantity-$done); @endphp
                                <tr><td>{{ $item->product?->product_name }}</td><td>{{ number_format((float)$item->quantity,3) }}</td><td>{{ number_format($done,3) }}</td><td>{{ number_format($remaining,3) }}</td><td><input class="dn-input" type="number" min="0" max="{{ $remaining }}" step="0.001" wire:model="quantities.{{ $item->id }}" @disabled($remaining <= 0)></td></tr>
                            @endforeach
                        </tbody></table></div>@error('items')<div class="dn-error">{{ $message }}</div>@enderror</div>
                    @endif
                    <div class="dn-field dn-field-full"><label>Notes</label><textarea class="dn-textarea" rows="2" wire:model="deliveryNotesRemarks"></textarea></div>
                </div>
                <div class="dn-actions"><button type="button" class="dn-btn dn-btn-secondary" wire:click="$set('showCreate', false)">Cancel</button><button type="button" class="dn-btn" wire:click="createDraft" wire:loading.attr="disabled">Save draft delivery note</button></div>
            </section>
        </div>
    @endif
</div>
