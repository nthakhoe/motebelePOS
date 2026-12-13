<?php

namespace App\Services;

use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
use App\Models\InventoryTransaction;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DeliveryNoteService
{
    public function createDraft(Sale $sale, array $data, array $quantities, User $user): DeliveryNote
    {
        return DB::transaction(function () use ($sale, $data, $quantities, $user) {
            $sale = Sale::query()->whereKey($sale->id)->where('company_id', $user->company_id)->lockForUpdate()->firstOrFail();
            if (! in_array($sale->status, ['draft', 'completed'], true) || ! str_starts_with((string) $sale->remarks, 'Converted from quotation ')) {
                throw ValidationException::withMessages(['sale' => 'This sale is not eligible for delivery.']);
            }
            
            $saleItems = $sale->items()->with('product')->get()->keyBy('id');
            if ($saleItems->isEmpty()) throw ValidationException::withMessages(['sale' => 'The sale has no items.']);

            $number = 'DN-' . now()->format('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
            $note = DeliveryNote::create([
                'company_id' => $sale->company_id,
                'branch_id' => $sale->branch_id ?? $user->branch_id,
                'sale_id' => $sale->id,
                'created_by' => $user->id,
                'delivery_note_number' => $number,
                'delivery_date' => $data['delivery_date'] ?? today(),
                'status' => 'draft',
                'delivery_address' => $data['delivery_address'] ?? null,
                'recipient_name' => $data['recipient_name'] ?? null,
                'recipient_phone' => $data['recipient_phone'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $added = 0;
            foreach ($quantities as $saleItemId => $rawQuantity) {
                $quantity = round((float) $rawQuantity, 3);
                if ($quantity <= 0) continue;
                $saleItem = $saleItems->get((int) $saleItemId);
                if (! $saleItem) throw ValidationException::withMessages(['items' => 'An item does not belong to this sale.']);
                $already = (float) DeliveryNoteItem::query()
                    ->where('sale_item_id', $saleItem->id)
                    ->whereHas('deliveryNote', fn ($q) => $q->where('status', 'confirmed'))
                    ->sum('quantity');
                $outstanding = round((float) $saleItem->quantity - $already, 3);
                if ($quantity > $outstanding) {
                    throw ValidationException::withMessages(['items' => "Delivery quantity for {$saleItem->product->product_name} exceeds outstanding quantity ({$outstanding})."]);
                }
                DeliveryNoteItem::create([
                    'delivery_note_id' => $note->id,
                    'sale_item_id' => $saleItem->id,
                    'product_id' => $saleItem->product_id,
                    'quantity' => $quantity,
                ]);
                $added++;
            }
            if (! $added) throw ValidationException::withMessages(['items' => 'Enter a delivery quantity for at least one item.']);
            return $note->load('items.product', 'sale.customer');
        });
    }

    public function confirm(DeliveryNote $deliveryNote, User $user): DeliveryNote
    {
        return DB::transaction(function () use ($deliveryNote, $user) {
            $note = DeliveryNote::query()->whereKey($deliveryNote->id)
                ->where('company_id', $user->company_id)->lockForUpdate()->firstOrFail();
            if ($note->status === 'confirmed') return $note->load('items.product', 'sale.customer');
            if ($note->status !== 'draft') throw new RuntimeException('Only draft delivery notes can be confirmed.');

            $sale = Sale::query()->whereKey($note->sale_id)->lockForUpdate()->firstOrFail();
            if (! str_starts_with((string) $sale->remarks, 'Converted from quotation ')) {
                throw new RuntimeException('Delivery notes in this workflow are restricted to quotation-converted sales.');
            }
            $items = $note->items()->with(['product', 'saleItem'])->get();
            if ($items->isEmpty()) throw new RuntimeException('This delivery note has no items.');

            foreach ($items as $line) {
                $product = $line->product;
                $saleItem = $line->saleItem;
                $alreadyDelivered = (float) DeliveryNoteItem::query()
                    ->where('sale_item_id', $saleItem->id)
                    ->whereHas('deliveryNote', fn ($q) => $q->where('status', 'confirmed')->where('delivery_notes.id', '!=', $note->id))
                    ->sum('quantity');
                if (round($alreadyDelivered + (float) $line->quantity, 3) > (float) $saleItem->quantity) {
                    throw new RuntimeException("Delivered quantity exceeds ordered quantity for {$product->product_name}.");
                }

                if (! $product->track_inventory || $product->is_service) continue;

                // Idempotency guard: one inventory OUT transaction per delivery-note line.
                $exists = InventoryTransaction::query()->where('reference_type', DeliveryNoteItem::class)
                    ->where('reference_id', (string) $line->id)->where('movement', 'OUT')->exists();
                if ($exists) continue;

                $branchId = (int) ($note->branch_id ?? $sale->branch_id ?? 0);
                if ($branchId <= 0) throw new RuntimeException('A branch must be assigned to the sale before confirming inventory delivery.');
                $stock = ProductStock::query()->where('company_id', $note->company_id)
                    ->where('branch_id', $branchId)->where('product_id', $product->id)
                    ->lockForUpdate()->first();
                if (! $stock) throw new RuntimeException("No stock record exists for {$product->product_name} at this branch.");

                $qty = (float) $line->quantity;
                if (! $product->allow_negative_stock && (float) $stock->quantity_available < $qty) {
                    throw new RuntimeException("Insufficient available stock for {$product->product_name}. Available: {$stock->quantity_available}; requested: {$qty}.");
                }
                $before = (float) $stock->quantity_on_hand;
                $stock->quantity_on_hand = round($before - $qty, 3);
                $stock->quantity_available = round((float) $stock->quantity_on_hand - (float) $stock->quantity_reserved, 3);
                $stock->last_sold_at = now();
                $stock->save();

                InventoryTransaction::forceCreate([
                    'company_id' => $note->company_id,
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'transaction_type' => 'Sale',
                    'reference_type' => DeliveryNoteItem::class,
                    'reference_id' => (string) $line->id,
                    'movement' => 'OUT',
                    'quantity_before' => $before,
                    'quantity' => -$qty,
                    'quantity_after' => $stock->quantity_on_hand,
                    'balance_after' => $stock->quantity_on_hand,
                    'unit_cost' => $stock->average_cost,
                    'total_cost' => round((float) $stock->average_cost * $qty, 2),
                    'remarks' => 'Confirmed delivery ' . $note->delivery_note_number,
                    'user_id' => $user->id,
                    'created_by' => $user->id,
                    'transaction_date' => today(),
                ]);
            }

            $note->update(['status' => 'confirmed', 'confirmed_by' => $user->id, 'confirmed_at' => now()]);
            return $note->fresh(['items.product', 'sale.customer', 'creator', 'confirmer']);
        });
    }
}
