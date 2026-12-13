<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LaybyCancellationService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function cancel(
        Sale $sale,
        User $cashier,
        string $reason
    ): Sale {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException(
                'A cancellation reason is required.'
            );
        }

        return DB::transaction(function () use (
            $sale,
            $cashier,
            $reason
        ) {
            $lockedSale = Sale::query()
                ->where('company_id', $cashier->company_id)
                ->where('branch_id', $cashier->branch_id)
                ->lockForUpdate()
                ->findOrFail($sale->id);

            if ($lockedSale->sale_type !== 'layby') {
                throw new InvalidArgumentException(
                    'Only lay-by sales can be cancelled through this workflow.'
                );
            }

            if ($lockedSale->status === 'cancelled') {
                throw new InvalidArgumentException(
                    'This lay-by has already been cancelled.'
                );
            }

            if ($lockedSale->status === 'refunded') {
                throw new InvalidArgumentException(
                    'A refunded sale cannot be cancelled as a lay-by.'
                );
            }

            if ($lockedSale->collected_at !== null) {
                throw new InvalidArgumentException(
                    'A collected lay-by cannot be cancelled.'
                );
            }

            if (! in_array($lockedSale->status, ['draft', 'completed'], true)) {
                throw new InvalidArgumentException(
                    'This lay-by is not in a cancellable status.'
                );
            }

            $items = $lockedSale->items()
                ->with('product')
                ->get();

            if ($items->isEmpty()) {
                throw new InvalidArgumentException(
                    'No items were found for this lay-by.'
                );
            }

            foreach ($items as $item) {
                if (! $item->product) {
                    throw new InvalidArgumentException(
                        "Product for sale item {$item->id} could not be found."
                    );
                }

                $this->inventoryService->releaseReservedStock(
                    product: $item->product,
                    branchId: (int) $lockedSale->branch_id,
                    quantity: (float) $item->quantity,
                );
            }

            $lockedSale->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
                'cancelled_by' => $cashier->id,
            ]);

            return $lockedSale->fresh([
                'customer',
                'items.product',
                'payments.paymentMethod',
                'cancelledBy',
                'collectedBy',
            ]);
        });
    }
}
