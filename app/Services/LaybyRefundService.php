<?php

namespace App\Services;

use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class LaybyRefundService
{
    public function __construct(
        protected RegisterSessionService $registerSessionService
    ) {}

    public function process(
        Sale $sale,
        User $cashier,
        int $paymentMethodId,
        float $amount,
        string $reason,
        ?string $referenceNumber = null
    ): Refund {

        $amount = round($amount, 2);
        $reason = trim($reason);
        $referenceNumber = filled($referenceNumber)
            ? trim($referenceNumber)
            : null;

        if ($amount <= 0) {
            throw new InvalidArgumentException(
                'Refund amount must be greater than zero.'
            );
        }

        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            throw new InvalidArgumentException(
                'The refund reason must be between 5 and 255 characters.'
            );
        }

        return DB::transaction(function () use (
            $sale,
            $cashier,
            $paymentMethodId,
            $amount,
            $reason,
            $referenceNumber
        ) {

            $lockedSale = Sale::query()
                ->where('company_id', $cashier->company_id)
                ->where('branch_id', $cashier->branch_id)
                ->lockForUpdate()
                ->findOrFail($sale->id);

            if ($lockedSale->sale_type !== 'layby') {
                throw new InvalidArgumentException(
                    'This refund workflow is only for lay-by sales.'
                );
            }

            if ($lockedSale->status !== 'cancelled') {
                throw new InvalidArgumentException(
                    'Only cancelled lay-bys can be refunded.'
                );
            }

            if ($lockedSale->collected_at !== null) {
                throw new InvalidArgumentException(
                    'A collected lay-by cannot be refunded through this workflow.'
                );
            }

            $paymentMethod = PaymentMethod::query()
                ->where('id', $paymentMethodId)
                ->where('is_active', true)
                ->where(function ($query) use ($cashier) {
                    $query
                        ->whereNull('company_id')
                        ->orWhere('company_id', $cashier->company_id);
                })
                ->first();

            if (! $paymentMethod) {
                throw new InvalidArgumentException(
                    'The selected refund method is unavailable.'
                );
            }

            if (
                $paymentMethod->requires_reference &&
                blank($referenceNumber)
            ) {
                throw new InvalidArgumentException(
                    'A transaction reference is required for this refund method.'
                );
            }

            /*
             * Calculate the money actually received.
             *
             * Lay-by payments contain the actual deposits and
             * instalments. The outstanding balance is not a payment.
             */
            $received = round(
                (float) $lockedSale->payments()
                    ->whereRaw('LOWER(status) = ?', ['completed'])
                    ->sum('amount_paid'),
                2
            );

            $alreadyRefunded = round(
                (float) $lockedSale->refunds()
                    ->whereRaw('LOWER(status) = ?', ['completed'])
                    ->sum('total_amount'),
                2
            );

            $refundable = max(
                0,
                round($received - $alreadyRefunded, 2)
            );

            if ($amount > $refundable) {
                throw new InvalidArgumentException(
                    'The refund exceeds the remaining refundable amount of LSL ' .
                    number_format($refundable, 2) . '.'
                );
            }

            /*
             * Record the refund against the cashier's open register.
             */
            $registerSession = $this->registerSessionService->recordRefund(
                $lockedSale,
                $amount,
                $cashier->id
            );

            return Refund::create([
                'company_id' => $lockedSale->company_id,
                'branch_id' => $lockedSale->branch_id,
                'sale_id' => $lockedSale->id,
                'user_id' => $cashier->id,
                'register_id' => $registerSession->id,
                'refund_number' => 'REF-' .
                    now()->format('YmdHis') . '-' .
                    Str::upper(Str::random(5)),
                'total_amount' => $amount,
                'refund_method' => $paymentMethod->name,
                'reference_number' => $referenceNumber,
                'reason' => $reason,
                'status' => 'completed',
                'refunded_at' => now(),
            ]);
        });
    }
}
