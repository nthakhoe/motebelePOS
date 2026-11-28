<div class="motebele-quotation">
    <style>
        .motebele-quotation { color: #202938; }
        .motebele-quotation .mq-panel { background: #fff; border: 1px solid #e3e7ed; border-radius: 12px; padding: 20px; margin-bottom: 18px; }
        .motebele-quotation .mq-heading { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px; }
        .motebele-quotation h2 { font-size:18px; font-weight:700; margin:0; }
        .motebele-quotation .mq-muted { color:#687386; font-size:13px; }
        .motebele-quotation label { display:block; font-size:13px; font-weight:600; margin-bottom:6px; }
        .motebele-quotation input, .motebele-quotation select, .motebele-quotation textarea { width:100%; border:1px solid #cfd6df; border-radius:7px; padding:9px 11px; background:#fff; color:#202938; }
        .motebele-quotation input:focus, .motebele-quotation select:focus, .motebele-quotation textarea:focus { outline:2px solid rgba(37,99,235,.15); border-color:#4779c7; }
        .motebele-quotation .mq-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
        .motebele-quotation .mq-search-results { border:1px solid #e3e7ed; border-radius:8px; margin-top:8px; max-height:260px; overflow:auto; }
        .motebele-quotation .mq-product { display:flex; justify-content:space-between; gap:12px; width:100%; padding:10px 12px; border:0; border-bottom:1px solid #edf0f4; background:#fff; text-align:left; cursor:pointer; }
        .motebele-quotation .mq-product:last-child { border-bottom:0; }
        .motebele-quotation .mq-product:hover { background:#f5f8fc; }
        .motebele-quotation .mq-table-wrap { overflow-x:auto; }
        .motebele-quotation table { width:100%; border-collapse:collapse; min-width:700px; }
        .motebele-quotation th { text-align:left; font-size:12px; color:#687386; padding:10px 8px; border-bottom:1px solid #e3e7ed; }
        .motebele-quotation td { padding:10px 8px; border-bottom:1px solid #edf0f4; vertical-align:middle; }
        .motebele-quotation td input { min-width:85px; }
        .motebele-quotation .mq-summary { margin-left:auto; max-width:360px; }
        .motebele-quotation .mq-total { font-size:20px; font-weight:800; }
        .motebele-quotation .mq-summary-row { display:flex; justify-content:space-between; padding:5px 0; }
        .motebele-quotation .mq-actions { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:10px; }
        .motebele-quotation .mq-btn { border:0; border-radius:7px; padding:10px 16px; font-weight:700; cursor:pointer; }
        .motebele-quotation .mq-primary { background:#1f5fae; color:#fff; }
        .motebele-quotation .mq-secondary { background:#eef2f7; color:#253247; }
        .motebele-quotation .mq-danger { background:#fff0f0; color:#a52828; }
        .motebele-quotation .mq-alert { padding:12px 14px; border-radius:8px; margin-bottom:16px; background:#eef8f0; border:1px solid #cbe8d0; }
        .motebele-quotation .mq-error { color:#b42318; font-size:12px; margin-top:5px; }
        @media (max-width:700px) { .motebele-quotation .mq-grid { grid-template-columns:1fr; } .motebele-quotation .mq-panel { padding:14px; } }
    </style>

    @if ($saved)
        <div class="mq-alert"><strong>{{ $quotationNumber }}</strong> — {{ $statusMessage }}</div>
        <div class="mq-muted" style="margin-bottom:12px">No stock has been deducted and no Lekuka receipt has been submitted.</div>
        <div class="mq-actions"><button type="button" class="mq-btn mq-secondary" wire:click="close">Close</button></div>
    @else
        <div class="mq-panel">
            <div class="mq-heading">
                <div>
                    <h2>Edit quotation — {{ $quotationNumber }}</h2>
                    <div class="mq-muted">Update the customer, items, prices and terms. Changes are saved as a new revision when editing a rejected quotation.</div>
                </div>
                <div class="mq-muted">Currency: LSL</div>
            </div>

            <div class="mq-grid">
                <div>
                    <label for="mq-customer">Customer *</label>
                    <select id="mq-customer" wire:model="customerId">
                        <option value="">Select customer</option>
                        @foreach ($this->customers as $customer)
                            <option value="{{ $customer->id }}">
                                {{ $customer->business_name ?: trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? '')) }}
                                @if ($customer->customer_code) — {{ $customer->customer_code }} @endif
                            </option>
                        @endforeach
                    </select>
                    @error('customerId') <div class="mq-error">{{ $message }}</div> @enderror
                </div>
                <div class="mq-grid">
                    <div>
                        <label for="mq-date">Quotation date *</label>
                        <input id="mq-date" type="date" wire:model="quotationDate">
                        @error('quotationDate') <div class="mq-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="mq-valid">Valid until *</label>
                        <input id="mq-valid" type="date" wire:model="validUntil">
                        @error('validUntil') <div class="mq-error">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="mq-panel">
            <div class="mq-heading">
                <div>
                    <h2>Add products</h2>
                    <div class="mq-muted">Search by product name, SKU or barcode.</div>
                </div>
            </div>
            <input type="search" wire:model.live.debounce.300ms="productSearch" placeholder="Search products...">
            @if (trim($productSearch) !== '')
                <div class="mq-search-results">
                    @forelse ($this->products as $product)
                        <button type="button" class="mq-product" wire:click="addProduct({{ $product->id }})">
                            <span>
                                <strong>{{ $product->product_name }}</strong><br>
                                <span class="mq-muted">{{ $product->sku }}</span>
                            </span>
                            <strong>LSL {{ number_format((float) $product->selling_price, 2) }}</strong>
                        </button>
                    @empty
                        <div class="mq-muted" style="padding:12px">No matching active products found.</div>
                    @endforelse
                </div>
            @endif
        </div>

        <div class="mq-panel">
            <div class="mq-heading">
                <div>
                    <h2>Quotation items</h2>
                    <div class="mq-muted">Adjust quantity, unit price and discount before saving.</div>
                </div>
            </div>

            @error('cart') <div class="mq-error">{{ $message }}</div> @enderror
            @error('items') <div class="mq-error">{{ $message }}</div> @enderror

            <div class="mq-table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th style="width:115px">Quantity</th>
                            <th style="width:140px">Unit price</th>
                            <th style="width:130px">Line discount</th>
                            <th style="width:140px">Line total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cart as $productId => $line)
                            @php
                                $product = \App\Models\Product::query()->where('company_id', auth()->user()->company_id)->find($productId);
                                $lineTotal = 0;
                                try {
                                    $calculated = app(\App\Services\QuotationService::class)->calculateCart(auth()->user(), [$line]);
                                    $lineTotal = $calculated['total'];
                                } catch (\Throwable $e) {}
                            @endphp
                            <tr wire:key="quotation-product-{{ $productId }}">
                                <td>
                                    <strong>{{ $product?->product_name ?? ('Product #' . $productId) }}</strong>
                                    <div class="mq-muted">{{ $product?->sku }}</div>
                                </td>
                                <td><input type="number" min="0.001" step="0.001" wire:model.live.debounce.400ms="cart.{{ $productId }}.quantity"></td>
                                <td><input type="number" min="0" step="0.01" wire:model.live.debounce.400ms="cart.{{ $productId }}.unit_price"></td>
                                <td><input type="number" min="0" step="0.01" wire:model.live.debounce.400ms="cart.{{ $productId }}.discount"></td>
                                <td><strong>LSL {{ number_format((float) $lineTotal, 2) }}</strong></td>
                                <td><button type="button" class="mq-btn mq-danger" wire:click="removeProduct({{ $productId }})">Remove</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="mq-muted">No products added yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mq-summary" style="margin-top:18px">
                <div class="mq-summary-row"><span>Subtotal</span><strong>LSL {{ number_format((float) $this->summary['subtotal'], 2) }}</strong></div>
                <div class="mq-summary-row"><span>Discount</span><strong>LSL {{ number_format((float) $this->summary['discount'], 2) }}</strong></div>
                <div class="mq-summary-row"><span>Tax</span><strong>LSL {{ number_format((float) $this->summary['tax'], 2) }}</strong></div>
                <div class="mq-summary-row mq-total"><span>Total</span><span>LSL {{ number_format((float) $this->summary['total'], 2) }}</span></div>
            </div>
        </div>

        <div class="mq-panel">
            <div class="mq-grid">
                <div>
                    <label for="mq-customer-notes">Notes for customer</label>
                    <textarea id="mq-customer-notes" rows="3" wire:model="customerNotes"></textarea>
                </div>
                <div>
                    <label for="mq-internal-notes">Internal notes (not printed)</label>
                    <textarea id="mq-internal-notes" rows="3" wire:model="internalNotes"></textarea>
                </div>
                <div style="grid-column:1/-1">
                    <label for="mq-terms">Terms and conditions</label>
                    <textarea id="mq-terms" rows="4" wire:model="termsAndConditions"></textarea>
                </div>
            </div>
            @error('quotation') <div class="mq-error">{{ $message }}</div> @enderror
            @error('validUntil') <div class="mq-error">{{ $message }}</div> @enderror
        </div>

        <div class="mq-actions">
            <button type="button" class="mq-btn mq-secondary" wire:click="saveChanges" wire:loading.attr="disabled">
                Save Changes
            </button>
            <button type="button" class="mq-btn mq-primary" wire:click="submitForApproval" wire:loading.attr="disabled">
                Save & Submit for Approval
            </button>
        </div>
        <div wire:loading class="mq-muted" style="margin-top:10px;text-align:right">Saving quotation...</div>
    @endif
</div>
