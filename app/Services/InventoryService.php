<?php

namespace App\Services;

use App\Models\ProductStock;
use App\Models\Product;
use App\Models\InventoryTransaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Exception;

class InventoryService
{
    public function __construct()
    {
        //
    }

    /**
     * Issue stock for an ordinary POS sale.
     */
    public function issueStock(
        Product $product,
        int $branchId,
        float $quantity,
        string $referenceType,
        int $referenceId,
        int $userId
    ): ProductStock {

        $this->validateQuantity($quantity);

        return DB::transaction(function () use (
            $product,
            $branchId,
            $quantity,
            $referenceType,
            $referenceId,
            $userId
        ) {

            $stock = ProductStock::where('product_id', $product->id)
                ->where('branch_id', $branchId)
                ->lockForUpdate()
                ->firstOrFail();

            if ((float) $stock->quantity_available < $quantity) {
                throw new Exception(
                    "Insufficient stock for {$product->product_name}"
                );
            }

            $quantityBefore = (float) $stock->quantity_on_hand;

            $stock->quantity_on_hand -= $quantity;

            $stock->quantity_available =
                $stock->quantity_on_hand -
                $stock->quantity_reserved;

            $stock->last_sold_at = now();

            $stock->save();

            $this->createInventoryTransaction(
                stock: $stock,
                product: $product,
                quantityBefore: $quantityBefore,
                quantityIssued: $quantity,
                referenceType: $referenceType,
                referenceId: $referenceId,
                userId: $userId
            );

            return $stock;
        });
    }

    /**
     * Reserve stock for a lay-by.
     *
     * Physical stock remains unchanged.
     * Available stock decreases by the reserved quantity.
     */
    public function reserveStock(
        Product $product,
        int $branchId,
        float $quantity
    ): ProductStock {

        $this->validateQuantity($quantity);

        return DB::transaction(function () use (
            $product,
            $branchId,
            $quantity
        ) {

            $stock = ProductStock::where('product_id', $product->id)
                ->where('branch_id', $branchId)
                ->lockForUpdate()
                ->firstOrFail();

            if ((float) $stock->quantity_available < $quantity) {
                throw new Exception(
                    "Insufficient available stock to reserve {$product->product_name}"
                );
            }

            $stock->quantity_reserved += $quantity;

            $stock->quantity_available =
                $stock->quantity_on_hand -
                $stock->quantity_reserved;

            $stock->save();

            return $stock;
        });
    }

    /**
     * Release previously reserved stock.
     *
     * Physical stock remains unchanged.
     * Available stock increases by the released quantity.
     */
    public function releaseReservedStock(
        Product $product,
        int $branchId,
        float $quantity
    ): ProductStock {

        $this->validateQuantity($quantity);

        return DB::transaction(function () use (
            $product,
            $branchId,
            $quantity
        ) {

            $stock = ProductStock::where('product_id', $product->id)
                ->where('branch_id', $branchId)
                ->lockForUpdate()
                ->firstOrFail();

            if ((float) $stock->quantity_reserved < $quantity) {
                throw new Exception(
                    "Reserved stock is insufficient for {$product->product_name}"
                );
            }

            $stock->quantity_reserved -= $quantity;

            $stock->quantity_available =
                $stock->quantity_on_hand -
                $stock->quantity_reserved;

            $stock->save();

            return $stock;
        });
    }

    /**
     * Fulfil a lay-by reservation when goods are collected.
     *
     * Physical stock and reserved stock both decrease.
     * Available stock remains unchanged because it was already
     * excluded when the reservation was created.
     */
    public function fulfilReservedStock(
        Product $product,
        int $branchId,
        float $quantity,
        string $referenceType,
        int $referenceId,
        int $userId
    ): ProductStock {

        $this->validateQuantity($quantity);

        return DB::transaction(function () use (
            $product,
            $branchId,
            $quantity,
            $referenceType,
            $referenceId,
            $userId
        ) {

            $stock = ProductStock::where('product_id', $product->id)
                ->where('branch_id', $branchId)
                ->lockForUpdate()
                ->firstOrFail();

            if ((float) $stock->quantity_reserved < $quantity) {
                throw new Exception(
                    "Insufficient reserved stock for {$product->product_name}"
                );
            }

            if ((float) $stock->quantity_on_hand < $quantity) {
                throw new Exception(
                    "Physical stock is insufficient for {$product->product_name}"
                );
            }

            $quantityBefore = (float) $stock->quantity_on_hand;

            $stock->quantity_on_hand -= $quantity;
            $stock->quantity_reserved -= $quantity;

            $stock->quantity_available =
                $stock->quantity_on_hand -
                $stock->quantity_reserved;

            $stock->last_sold_at = now();

            $stock->save();

            $this->createInventoryTransaction(
                stock: $stock,
                product: $product,
                quantityBefore: $quantityBefore,
                quantityIssued: $quantity,
                referenceType: $referenceType,
                referenceId: $referenceId,
                userId: $userId
            );

            return $stock;
        });
    }

    /**
     * Validate stock quantities.
     */
    protected function validateQuantity(float $quantity): void
    {
        if (! is_finite($quantity) || $quantity <= 0) {
            throw new InvalidArgumentException(
                'Stock quantity must be greater than zero.'
            );
        }
    }

    /**
     * Record an actual physical stock issue.
     */
    protected function createInventoryTransaction(
        ProductStock $stock,
        Product $product,
        float $quantityBefore,
        float $quantityIssued,
        string $referenceType,
        int $referenceId,
        int $userId
    ): void {

        InventoryTransaction::create([

            'company_id' => $stock->company_id,

            'branch_id' => $stock->branch_id,

            'product_id' => $product->id,

            'transaction_type' => 'Sale',

            'reference_type' => $referenceType,

            'reference_id' => $referenceId,

            'movement' => 'OUT',

            'quantity_before' => $quantityBefore,

            'quantity' => -$quantityIssued,

            'quantity_after' => $stock->quantity_on_hand,

            'balance_after' => $stock->quantity_on_hand,

            'unit_cost' => $stock->average_cost,

            'total_cost' => $stock->average_cost * $quantityIssued,

            'remarks' => 'POS Sale',

            'user_id' => $userId,

            'transaction_date' => now(),

        ]);
    }
}
