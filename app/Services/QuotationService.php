<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SalesDocumentSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuotationService
{
    public function __construct(
        protected SalesDocumentNumberService $numberService,
    ) {
    }

    /**
     * Calculate quotation lines using the same DiscountService and TaxService
     * methods used by the existing SalesService.
     */
    public function calculateCart(User $user, array $cart): array
    {
        if (! $user->company_id) {
            throw ValidationException::withMessages([
                'quotation' => 'Your user account is not assigned to a company.',
            ]);
        }

        if ($cart === []) {
            throw ValidationException::withMessages([
                'items' => 'Add at least one product to the quotation.',
            ]);
        }

        $discountService = app(\App\Services\DiscountService::class);
        $taxService = app(\App\Services\TaxService::class);

        $lines = [];
        $subtotal = 0.0;
        $discountTotal = 0.0;
        $taxTotal = 0.0;
        $grandTotal = 0.0;

        foreach ($cart as $row) {
            $productId = (int) ($row['product_id'] ?? 0);
            $quantity = (float) ($row['quantity'] ?? 0);
            $unitPrice = (float) ($row['unit_price'] ?? 0);
            $discount = (float) ($row['discount'] ?? 0);

            if ($productId < 1 || $quantity <= 0 || $unitPrice < 0 || $discount < 0) {
                throw ValidationException::withMessages([
                    'items' => 'Each quotation line must have a valid product, positive quantity, non-negative price and non-negative discount.',
                ]);
            }

            $product = Product::query()
                ->with('unit')
                ->where('company_id', $user->company_id)
                ->where('is_active', true)
                ->find($productId);

            if (! $product) {
                throw ValidationException::withMessages([
                    'items' => "Product ID {$productId} is unavailable or does not belong to your company.",
                ]);
            }

            $discountResult = $discountService->calculate(
                unitPrice: $unitPrice,
                quantity: $quantity,
                discount: $discount,
                costPrice: (float) $product->cost_price,
            );

            $taxResult = $taxService->calculateInclusive(
                price: $discountResult['effective_unit_price'],
                qty: $quantity,
                rate: (float) ($product->tax_rate ?? 0),
                additionalRate: (float) ($product->lekuka_additional_tax_rate ?? 0),
                additionalType: $product->lekuka_additional_tax_type,
                mainType: $product->lekuka_tax_type,
            );

            $line = [
                'product' => $product,
                'product_id' => $product->id,
                'unit_id' => $product->unit_id,
                'description' => $product->product_name,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount' => (float) $discountResult['discount'],
                'tax_rate' => (float) ($product->tax_rate ?? 0),
                'lekuka_tax_id' => $product->lekuka_tax_id,
                'lekuka_tax_type' => $product->lekuka_tax_type,
                'lekuka_tax_code' => $product->lekuka_tax_code,
                'lekuka_additional_tax_id' => $product->lekuka_additional_tax_id,
                'lekuka_additional_tax_type' => $product->lekuka_additional_tax_type,
                'lekuka_additional_tax_code' => $product->lekuka_additional_tax_code,
                'lekuka_additional_tax_rate' => $product->lekuka_additional_tax_rate,
                'tax_amount' => (float) $taxResult['tax'],
                'line_subtotal' => (float) $taxResult['subtotal'],
                'line_total' => (float) $taxResult['total'],
                'cost_price' => (float) $product->cost_price,
            ];

            $lines[] = $line;
            $subtotal += $line['line_subtotal'];
            $discountTotal += $line['discount'];
            $taxTotal += $line['tax_amount'];
            $grandTotal += $line['line_total'];
        }

        return [
            'lines' => $lines,
            'subtotal' => round($subtotal, 2),
            'discount' => round($discountTotal, 2),
            'tax' => round($taxTotal, 2),
            'total' => round($grandTotal, 2),
        ];
    }

    /**
     * Create a quotation in draft status. No stock, sale, payment or fiscal
     * receipt is created at this stage.
     */
    public function createDraft(
        User $user,
        int $customerId,
        array $cart,
        array $attributes = [],
    ): Quotation {
        return DB::transaction(function () use ($user, $customerId, $cart, $attributes) {
            if (! $user->company_id) {
                throw ValidationException::withMessages([
                    'company' => 'Your user account is not assigned to a company.',
                ]);
            }

            $settings = SalesDocumentSetting::firstOrCreate(
                ['company_id' => $user->company_id],
                ['quotation_approval_threshold' => 10000]
            );

            if ($settings->require_customer_before_quotation) {
                $customer = Customer::query()
                    ->where('company_id', $user->company_id)
                    ->where('is_active', true)
                    ->find($customerId);

                if (! $customer) {
                    throw ValidationException::withMessages([
                        'customerId' => 'Select an active customer belonging to your company.',
                    ]);
                }
            } else {
                $customer = Customer::query()
                    ->where('company_id', $user->company_id)
                    ->where('is_active', true)
                    ->find($customerId);

                if (! $customer) {
                    throw ValidationException::withMessages([
                        'customerId' => 'Select an active customer belonging to your company.',
                    ]);
                }
            }

            $calculation = $this->calculateCart($user, $cart);

            $quotationDate = $attributes['quotation_date'] ?? now()->toDateString();
            $validUntil = $attributes['valid_until']
                ?? now()->addDays((int) ($settings->default_validity_days ?: 30))->toDateString();

            $quotation = Quotation::create([
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
                'customer_id' => $customer->id,
                'created_by' => $user->id,
                'quotation_number' => $this->numberService->nextQuotationNumber(
                    (int) $user->company_id,
                    $user->branch_id ? (int) $user->branch_id : null,
                ),
                'status' => 'draft',
                'quotation_date' => $quotationDate,
                'valid_until' => $validUntil,
                'subtotal' => $calculation['subtotal'],
                'discount' => $calculation['discount'],
                'tax' => $calculation['tax'],
                'total' => $calculation['total'],
                'customer_notes' => $attributes['customer_notes'] ?? null,
                'terms_and_conditions' => $attributes['terms_and_conditions']
                    ?? $settings->default_terms_and_conditions,
                'internal_notes' => $attributes['internal_notes'] ?? null,
                'revision_number' => 1,
            ]);

            foreach ($calculation['lines'] as $index => $line) {
                QuotationItem::create([
                    'quotation_id' => $quotation->id,
                    'product_id' => $line['product_id'],
                    'unit_id' => $line['unit_id'],
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount' => $line['discount'],
                    'tax_rate' => $line['tax_rate'],
                    'lekuka_tax_id' => $line['lekuka_tax_id'],
                    'lekuka_tax_type' => $line['lekuka_tax_type'],
                    'lekuka_tax_code' => $line['lekuka_tax_code'],
                    'lekuka_additional_tax_id' => $line['lekuka_additional_tax_id'],
                    'lekuka_additional_tax_type' => $line['lekuka_additional_tax_type'],
                    'lekuka_additional_tax_code' => $line['lekuka_additional_tax_code'],
                    'lekuka_additional_tax_rate' => $line['lekuka_additional_tax_rate'],
                    'tax_amount' => $line['tax_amount'],
                    'line_total' => $line['line_total'],
                    'cost_price' => $line['cost_price'],
                    'sort_order' => $index + 1,
                ]);
            }

            return $quotation->fresh(['customer', 'items.product', 'items.unit']);
        });
    }


    /**
     * Update an editable quotation and replace its item snapshot atomically.
     * Rejected quotations move to a new revision; draft edits stay on revision 1.
     */
    public function updateEditable(
        Quotation $quotation,
        User $user,
        int $customerId,
        array $cart,
        array $attributes = [],
    ): Quotation {
        return DB::transaction(function () use ($quotation, $user, $customerId, $cart, $attributes) {
            $locked = Quotation::query()
                ->where('company_id', $user->company_id)
                ->lockForUpdate()
                ->findOrFail($quotation->id);

            if (! in_array($locked->status, ['draft', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'quotation' => 'Only draft or rejected quotations can be edited.',
                ]);
            }

            $customer = Customer::query()
                ->where('company_id', $user->company_id)
                ->where('is_active', true)
                ->find($customerId);

            if (! $customer) {
                throw ValidationException::withMessages([
                    'customerId' => 'Select an active customer belonging to your company.',
                ]);
            }

            $calculation = $this->calculateCart($user, $cart);
            $wasRejected = $locked->status === 'rejected';

            $locked->fill([
                'customer_id' => $customer->id,
                'quotation_date' => $attributes['quotation_date'] ?? $locked->quotation_date,
                'valid_until' => $attributes['valid_until'] ?? $locked->valid_until,
                'subtotal' => $calculation['subtotal'],
                'discount' => $calculation['discount'],
                'tax' => $calculation['tax'],
                'total' => $calculation['total'],
                'customer_notes' => $attributes['customer_notes'] ?? null,
                'internal_notes' => $attributes['internal_notes'] ?? null,
                'terms_and_conditions' => $attributes['terms_and_conditions'] ?? null,
                'revision_number' => (int) $locked->revision_number + ($wasRejected ? 1 : 0),
            ]);

            // Keep rejected decision and approval history in quotation_approvals;
            // clear only the current rejection state so the revised quotation can be resubmitted.
            if ($wasRejected) {
                $locked->status = 'draft';
                $locked->rejected_by = null;
                $locked->rejected_at = null;
                $locked->rejection_reason = null;
                $locked->submitted_for_approval_by = null;
                $locked->submitted_for_approval_at = null;
                $locked->approved_by = null;
                $locked->approved_at = null;
            }

            $locked->save();
            $locked->items()->delete();

            foreach ($calculation['lines'] as $index => $line) {
                $locked->items()->create([
                    'product_id' => $line['product_id'],
                    'unit_id' => $line['unit_id'],
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount' => $line['discount'],
                    'tax_rate' => $line['tax_rate'],
                    'lekuka_tax_id' => $line['lekuka_tax_id'],
                    'lekuka_tax_type' => $line['lekuka_tax_type'],
                    'lekuka_tax_code' => $line['lekuka_tax_code'],
                    'lekuka_additional_tax_id' => $line['lekuka_additional_tax_id'],
                    'lekuka_additional_tax_type' => $line['lekuka_additional_tax_type'],
                    'lekuka_additional_tax_code' => $line['lekuka_additional_tax_code'],
                    'lekuka_additional_tax_rate' => $line['lekuka_additional_tax_rate'],
                    'tax_amount' => $line['tax_amount'],
                    'line_total' => $line['line_total'],
                    'cost_price' => $line['cost_price'],
                    'sort_order' => $index + 1,
                ]);
            }

            return $locked->fresh(['customer', 'items.product', 'items.unit', 'approvals']);
        });
    }

}
