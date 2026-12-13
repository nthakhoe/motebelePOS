<?php

namespace App\Services;

use App\Models\Quotation;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuotationConversionService
{
    /**
     * Convert an accepted quotation into one existing Sale and its SaleItems.
     *
     * This operation deliberately does not create payments, issue stock, open
     * or attach a register session, complete the sale, or submit a Lekuka receipt.
     * Delivery confirmation will own stock deduction for quotation-origin sales.
     */
    public function convert(Quotation $quotation, User $actor): Sale
    {
        return DB::transaction(function () use ($quotation, $actor) {
            /** @var Quotation $locked */
            $locked = Quotation::query()
                ->where('company_id', $actor->company_id)
                ->lockForUpdate()
                ->with(['items' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
                ->findOrFail($quotation->id);

            // Idempotency: repeated clicks return the already-created Sale.
            if ($locked->converted_sale_id) {
                return Sale::query()
                    ->where('company_id', $locked->company_id)
                    ->findOrFail($locked->converted_sale_id);
            }

            if ($locked->status !== 'accepted') {
                throw ValidationException::withMessages([
                    'quotation' => 'Only customer-accepted quotations can be converted into a sale.',
                ]);
            }

            if (! $locked->customer_id || $locked->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'quotation' => 'The accepted quotation must have a customer and at least one item before conversion.',
                ]);
            }

            // SaleItem requires product_id and unit_id. Quotation snapshots allow
            // these to become null if their master records were removed; conversion
            // must stop rather than create incomplete sale lines.
            foreach ($locked->items as $item) {
                if (! $item->product_id || ! $item->unit_id) {
                    throw ValidationException::withMessages([
                        'quotation' => "Quotation item '{$item->description}' no longer has a valid product and unit. Restore the master record before converting.",
                    ]);
                }

                $productExists = DB::table('products')
                    ->where('id', $item->product_id)
                    ->where('company_id', $locked->company_id)
                    ->exists();

                $unitExists = DB::table('units')
                    ->where('id', $item->unit_id)
                    ->exists();

                if (! $productExists || ! $unitExists) {
                    throw ValidationException::withMessages([
                        'quotation' => "The product or unit for '{$item->description}' is no longer available. No sale was created.",
                    ]);
                }
            }

            $sale = Sale::create([
                'company_id' => $locked->company_id,
                'branch_id' => $locked->branch_id,
                // No register session is assigned: conversion is not a checkout.
                'register_id' => null,
                'user_id' => $actor->id,
                'customer_id' => $locked->customer_id,
                // Globally unique and traceable to the originating quotation.
                'sale_number' => 'SAL-' . now()->format('YmdHis') . '-Q' . $locked->id,
                'subtotal' => $locked->subtotal,
                'discount' => $locked->discount,
                'tax' => $locked->tax,
                'total' => $locked->total,
                'amount_paid' => 0,
                'change' => 0,
                'sale_type' => 'cash',
                'status' => 'draft',
                'submitted_to_lekuka' => false,
                'lekuka_receipt_id' => null,
                'qr_code' => null,
                'remarks' => 'Converted from quotation ' . $locked->quotation_number,
                'completed_at' => null,
            ]);

            foreach ($locked->items as $item) {
                $quantity = (float) $item->quantity;
                $costPrice = (float) $item->cost_price;
                $lineSubtotalExcludingTax = (float) $item->line_total - (float) $item->tax_amount;

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item->product_id,
                    'unit_id' => $item->unit_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount' => $item->discount,
                    'tax_rate' => $item->tax_rate,
                    'lekuka_tax_id' => $item->lekuka_tax_id,
                    'lekuka_tax_type' => $item->lekuka_tax_type,
                    'lekuka_tax_code' => $item->lekuka_tax_code,
                    'lekuka_additional_tax_id' => $item->lekuka_additional_tax_id,
                    'lekuka_additional_tax_type' => $item->lekuka_additional_tax_type,
                    'lekuka_additional_tax_code' => $item->lekuka_additional_tax_code,
                    'lekuka_additional_tax_rate' => $item->lekuka_additional_tax_rate,
                    'tax_amount' => $item->tax_amount,
                    'line_total' => $item->line_total,
                    'cost_price' => $item->cost_price,
                    'profit' => round($lineSubtotalExcludingTax - ($costPrice * $quantity), 2),
                    'remarks' => $item->remarks,
                ]);
            }

            // The unique converted_sale_id column on quotations and this row lock
            // prevent duplicate conversion under concurrent requests.
            $locked->update([
                'status' => 'converted',
                'converted_sale_id' => $sale->id,
                'converted_at' => now(),
            ]);

            return $sale->fresh(['customer', 'items.product', 'items.unit']);
        }, 3);
    }
}
