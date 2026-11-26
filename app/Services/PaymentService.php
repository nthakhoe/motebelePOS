<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentService
{
    /**
     * Record multiple payment allocations for a sale.
     *
     * Each entry:
     * payment_method_id
     * amount_paid       - amount allocated to the sale
     * amount_received   - amount physically received (cash only)
     * reference_number  - optional
     * authorization_code - optional
     * remarks           - optional
     */
    public function recordPayments(
        Sale $sale,
        array $payments,
        User $cashier
    ): array {
        return DB::transaction(function () use ($sale, $payments, $cashier) {
            if (empty($payments)) {
                throw new InvalidArgumentException(
                    'At least one payment method is required.'
                );
            }

            $totalAllocated = 0;
            $totalChange = 0;
            $recordedPayments = [];

            foreach ($payments as $entry) {
                $method = PaymentMethod::query()
                    ->where('is_active', true)
                    ->where(function ($query) use ($cashier) {
                        $query->whereNull('company_id')
                            ->orWhere('company_id', $cashier->company_id);
                    })
                    ->findOrFail($entry['payment_method_id']);

                $allocated = round((float) ($entry['amount_paid'] ?? 0), 2);

                if ($allocated <= 0) {
                    throw new InvalidArgumentException(
                        'Each payment allocation must be greater than zero.'
                    );
                }

                $received = $method->is_cash
                    ? round((float) ($entry['amount_received'] ?? 0), 2)
                    : $allocated;

                if ($method->is_cash && $received < $allocated) {
                    throw new InvalidArgumentException(
                        'Cash received cannot be less than the cash allocation.'
                    );
                }

                if (! $method->is_cash && $received != $allocated) {
                    throw new InvalidArgumentException(
                        'Non-cash payments cannot generate change.'
                    );
                }

                if (
                    $method->requires_reference
                    && empty($entry['reference_number'])
                ) {
                    throw new InvalidArgumentException(
                        "A reference number is required for {$method->name}."
                    );
                }

                $change = $method->is_cash
                    ? round($received - $allocated, 2)
                    : 0;

                $recordedPayments[] = Payment::create([
                    'company_id' => $sale->company_id,
                    'branch_id' => $sale->branch_id,
                    'sale_id' => $sale->id,
                    'payment_method_id' => $method->id,
                    'user_id' => $cashier->id,
                    'amount_due' => $allocated,
                    'amount_received' => $received,
                    'amount_paid' => $allocated,
                    'change_amount' => $change,
                    'reference_number' => $entry['reference_number'] ?? null,
                    'authorization_code' => $entry['authorization_code'] ?? null,
                    'status' => 'completed',
                    'payment_date' => now(),
                    'remarks' => $entry['remarks'] ?? null,
                ]);

                $totalAllocated += $allocated;
                $totalChange += $change;
            }

            $totalAllocated = round($totalAllocated, 2);
            $totalChange = round($totalChange, 2);
            $saleTotal = round((float) $sale->total, 2);

            if ($totalAllocated > $saleTotal) {
                throw new InvalidArgumentException(
                    'Payment allocations exceed the sale total.'
                );
            }

            if ($totalAllocated < $saleTotal) {
                throw new InvalidArgumentException(
                    'Payment allocations do not cover the full sale total.'
                );
            }

            $sale->update([
                'amount_paid' => $totalAllocated,
                'change' => $totalChange,
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            return collect($recordedPayments)
                ->map(fn ($payment) => $payment->load('paymentMethod'))
                ->all();
        });
    }
}
