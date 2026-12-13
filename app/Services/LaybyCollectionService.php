<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LaybyCollectionService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function collect(Sale $sale, User $cashier): Sale
    {
        return DB::transaction(function () use ($sale, $cashier) {

            $lockedSale = Sale::query()
                ->where('company_id', $cashier->company_id)
                ->where('branch_id', $cashier->branch_id)
                ->lockForUpdate()
                ->findOrFail($sale->id);

            if ($lockedSale->sale_type !== 'layby') {
                throw new InvalidArgumentException(
                    'This sale is not a lay-by.'
                );
            }

            if ($lockedSale->status !== 'completed') {
                throw new InvalidArgumentException(
                    'The lay-by must be fully paid before collection.'
                );
            }

            if ($lockedSale->collected_at !== null) {
                throw new InvalidArgumentException(
                    'This lay-by has already been collected.'
                );
            }

            $items = $lockedSale->items()
                ->with('product')
                ->get();

            if ($items->isEmpty()) {
                throw new InvalidArgumentException(
                    'No sale items were found for this lay-by.'
                );
            }

            foreach ($items as $item) {

                if (! $item->product) {
                    throw new InvalidArgumentException(
                        "Product for sale item {$item->id} could not be found."
                    );
                }

                $this->inventoryService->fulfilReservedStock(
                    product: $item->product,
                    branchId: (int) $lockedSale->branch_id,
                    quantity: (float) $item->quantity,
                    referenceType: Sale::class,
                    referenceId: (int) $lockedSale->id,
                    userId: (int) $cashier->id,
                );
            }

            $lockedSale->update([
                'collected_at' => now(),
                'collected_by' => $cashier->id,
            ]);

            return $lockedSale->fresh([
                'customer',
                'items.product',
                'payments.paymentMethod',
                'collectedBy',
            ]);
        });
    }
}
