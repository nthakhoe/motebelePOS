<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentService
{
    /**
     * Existing POS checkout entry point. It deliberately continues to require
     * full settlement so existing cashier checkout behaviour is unchanged.
     */
    public function recordPayments(Sale $sale, array $payments, User $cashier): array
    {
        return DB::transaction(function () use ($sale, $payments, $cashier) {
            $lockedSale = Sale::query()->lockForUpdate()->findOrFail($sale->id);

            if ($lockedSale->status !== 'draft') {
                throw new InvalidArgumentException('Only draft sales can be settled through checkout.');
            }

            $alreadyPaid = $this->completedPaymentsTotal($lockedSale);
            if ($alreadyPaid > 0 || (float) $lockedSale->amount_paid > 0) {
                throw new InvalidArgumentException('This sale already has payments. Record any further amount as an instalment.');
            }

            $recorded = $this->createPaymentEntries($lockedSale, $payments, $cashier);
            $allocated = $this->sumAllocated($recorded);
            $saleTotal = round((float) $lockedSale->total, 2);

            if ($allocated !== $saleTotal) {
                throw new InvalidArgumentException('Payment allocations must cover the full sale total. Use a deposit or credit workflow for partial payments.');
            }

            $lockedSale->update([
                'amount_paid' => $allocated,
                'change' => $this->sumChange($recorded),
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            return $this->loadPaymentMethods($recorded);
        });
    }

    /**
     * Record the first payment against a quotation-converted sale.
     * Remaining value is treated as customer credit and checked against the
     * customer's permission and available credit limit.
     */
    public function recordDeposit(
        Sale $sale,
        array $payments,
        User $cashier,
        string $saleType = 'layby'
    ): array {
        if (! in_array($saleType, ['layby', 'credit'], true)) {
            throw new InvalidArgumentException('Sale type must be layby or credit.');
        }

        return DB::transaction(function () use ($sale, $payments, $cashier, $saleType) {
            $lockedSale = Sale::query()->lockForUpdate()->findOrFail($sale->id);
            $this->assertEligibleConvertedSale($lockedSale);

            if ($this->completedPaymentsTotal($lockedSale) > 0 || (float) $lockedSale->amount_paid > 0) {
                throw new InvalidArgumentException('An initial deposit has already been recorded. Use the instalment workflow.');
            }

            $recorded = $payments === []
                ? []
                : $this->createPaymentEntries($lockedSale, $payments, $cashier);

            $paid = $this->sumAllocated($recorded);
            $total = round((float) $lockedSale->total, 2);

            if ($paid > $total) {
                throw new InvalidArgumentException('Payment allocations exceed the sale total.');
            }

            $outstanding = round($total - $paid, 2);
            if ($outstanding > 0) {
                $customer = $this->lockAndValidateCustomerCredit($lockedSale, $outstanding);
                $customer->increment('current_balance', $outstanding);
            }

            $lockedSale->update([
                'sale_type' => $outstanding > 0 ? $saleType : 'cash',
                'amount_paid' => $paid,
                'change' => $this->sumChange($recorded),
                // Keep partially paid and unpaid sales in draft until settled.
                'status' => $outstanding <= 0 ? 'completed' : 'draft',
                'completed_at' => $outstanding <= 0 ? now() : null,
            ]);

            return $this->loadPaymentMethods($recorded);
        });
    }

    
    /**
     * Record the initial deposit for a POS lay-by.
     *
     * Does not use the customer's ordinary credit limit or current balance.
     */
    public function recordLaybyDeposit(
        Sale $sale,
        array $payments,
        User $cashier
    ): array {

        return DB::transaction(function () use ($sale, $payments, $cashier) {

            $lockedSale = Sale::query()
                ->lockForUpdate()
                ->findOrFail($sale->id);

            if ($lockedSale->sale_type !== 'layby') {
                throw new InvalidArgumentException(
                    'This is not a lay-by sale.'
                );
            }

            if ($lockedSale->status !== 'draft') {
                throw new InvalidArgumentException(
                    'Only draft lay-by sales can receive an initial deposit.'
                );
            }

            if (! $lockedSale->customer_id) {
                throw new InvalidArgumentException(
                    'A registered customer is required for a lay-by.'
                );
            }

            $customer = Customer::query()
                ->where('company_id', $lockedSale->company_id)
                ->find($lockedSale->customer_id);

            if (! $customer) {
                throw new InvalidArgumentException(
                    'The selected customer could not be found.'
                );
            }

            if (
                $this->completedPaymentsTotal($lockedSale) > 0 ||
                (float) $lockedSale->amount_paid > 0
            ) {
                throw new InvalidArgumentException(
                    'An initial lay-by deposit has already been recorded.'
                );
            }

            $recorded = $this->createPaymentEntries(
                $lockedSale,
                $payments,
                $cashier
            );

            $paid = $this->sumAllocated($recorded);
            $total = round((float) $lockedSale->total, 2);

            if ($paid >= $total) {
                throw new InvalidArgumentException(
                    'The initial lay-by deposit must be less than the full sale total.'
                );
            }

            $lockedSale->update([
                'amount_paid' => $paid,
                'change' => $this->sumChange($recorded),
                'status' => 'draft',
                'completed_at' => null,
            ]);

            return $this->loadPaymentMethods($recorded);
        });
    }


    /** Record one or more subsequent instalments against an existing credit/layby sale. */
    public function recordInstalment(Sale $sale, array $payments, User $cashier): array
    {
        return DB::transaction(function () use ($sale, $payments, $cashier) {
            $lockedSale = Sale::query()->lockForUpdate()->findOrFail($sale->id);

            if (! in_array($lockedSale->sale_type, ['credit', 'layby'], true)) {
                throw new InvalidArgumentException('Instalments are only available for credit and lay-by sales.');
            }

            if (in_array($lockedSale->status, ['cancelled', 'refunded'], true)) {
                throw new InvalidArgumentException('Payments cannot be recorded against cancelled or refunded sales.');
            }

            $balance = round((float) $lockedSale->total - (float) $lockedSale->amount_paid, 2);
            if ($balance <= 0) {
                throw new InvalidArgumentException('This sale has no outstanding balance.');
            }

            $recorded = $this->createPaymentEntries($lockedSale, $payments, $cashier);
            $paidNow = $this->sumAllocated($recorded);

            if ($paidNow > $balance) {
                throw new InvalidArgumentException('The instalment exceeds the outstanding sale balance.');
            }

            $newPaid = round((float) $lockedSale->amount_paid + $paidNow, 2);
            $newBalance = round((float) $lockedSale->total - $newPaid, 2);

            // Only ordinary credit sales affect the customer's credit balance.
            // Lay-by balances are tracked through the sale itself.
            if (
                $lockedSale->sale_type === 'credit' &&
                $lockedSale->customer_id
            ) {
                $customer = Customer::query()
                    ->where('company_id', $lockedSale->company_id)
                    ->lockForUpdate()
                    ->find($lockedSale->customer_id);

                if ($customer && $newBalance < $balance) {
                    $customer->update([
                        'current_balance' => max(
                            0,
                            round((float) $customer->current_balance - $paidNow, 2)
                        ),
                    ]);
                }
            }

            $lockedSale->update([
                'amount_paid' => $newPaid,
                'status' => $newBalance <= 0 ? 'completed' : 'draft',
                'completed_at' => $newBalance <= 0 ? now() : null,
            ]);

            return $this->loadPaymentMethods($recorded);
        });
    }

    private function createPaymentEntries(Sale $sale, array $payments, User $cashier): array
    {
        if ($payments === []) {
            throw new InvalidArgumentException('At least one payment method is required.');
        }

        $recorded = [];

        foreach ($payments as $entry) {
            $methodId = $entry['payment_method_id'] ?? null;
            if (! $methodId) {
                throw new InvalidArgumentException('A payment method is required.');
            }

            $method = PaymentMethod::query()
                ->where('is_active', true)
                ->where(function ($query) use ($cashier) {
                    $query->whereNull('company_id')->orWhere('company_id', $cashier->company_id);
                })
                ->findOrFail($methodId);

            $allocated = round((float) ($entry['amount_paid'] ?? 0), 2);
            if ($allocated <= 0) {
                throw new InvalidArgumentException('Each payment allocation must be greater than zero.');
            }

            $received = $method->is_cash
                ? round((float) ($entry['amount_received'] ?? $allocated), 2)
                : $allocated;

            if ($method->is_cash && $received < $allocated) {
                throw new InvalidArgumentException('Cash received cannot be less than the amount allocated.');
            }
            if (! $method->is_cash && $received !== $allocated) {
                throw new InvalidArgumentException('Non-cash payments cannot generate change.');
            }
            if ($method->requires_reference && empty($entry['reference_number'])) {
                throw new InvalidArgumentException("A reference number is required for {$method->name}.");
            }

            $recorded[] = Payment::create([
                'company_id' => $sale->company_id,
                'branch_id' => $sale->branch_id,
                'sale_id' => $sale->id,
                'payment_method_id' => $method->id,
                'user_id' => $cashier->id,
                'amount_due' => $allocated,
                'amount_received' => $received,
                'amount_paid' => $allocated,
                'change_amount' => $method->is_cash ? round($received - $allocated, 2) : 0,
                'reference_number' => $entry['reference_number'] ?? null,
                'authorization_code' => $entry['authorization_code'] ?? null,
                'status' => 'completed',
                'payment_date' => $entry['payment_date'] ?? now(),
                'remarks' => $entry['remarks'] ?? null,
            ]);
        }

        return $recorded;
    }

    private function lockAndValidateCustomerCredit(Sale $sale, float $newOutstanding): Customer
    {
        if (! $sale->customer_id) {
            throw new InvalidArgumentException('A registered customer is required for a credit balance.');
        }

        $customer = Customer::query()
            ->where('company_id', $sale->company_id)
            ->lockForUpdate()
            ->find($sale->customer_id);

        if (! $customer) {
            throw new InvalidArgumentException('The selected customer could not be found.');
        }

        if (! $customer->allow_credit) {
            throw new InvalidArgumentException('Credit is disabled for this customer. A full payment is required.');
        }

        $currentBalance = round((float) $customer->current_balance, 2);
        $limit = round((float) $customer->credit_limit, 2);
        $projected = round($currentBalance + $newOutstanding, 2);

        if ($limit <= 0 || $projected > $limit) {
            $available = max(0, round($limit - $currentBalance, 2));
            throw new InvalidArgumentException(sprintf(
                'This transaction exceeds the customer credit limit. Available credit: LSL %s.',
                number_format($available, 2)
            ));
        }

        return $customer;
    }

    private function assertEligibleConvertedSale(Sale $sale): void
    {
        if ($sale->status !== 'draft') {
            throw new InvalidArgumentException('Only draft sales can receive an initial deposit or credit arrangement.');
        }

        if (! str_starts_with((string) $sale->remarks, 'Converted from quotation')) {
            throw new InvalidArgumentException('Deposits and credit arrangements are currently restricted to quotation-converted sales.');
        }

        if ($sale->submitted_to_lekuka) {
            throw new InvalidArgumentException('This sale has already been submitted to Lekuka.');
        }
    }

    private function completedPaymentsTotal(Sale $sale): float
    {
        return round((float) $sale->payments()->whereRaw('LOWER(status) = ?', ['completed'])->sum('amount_paid'), 2);
    }

    private function sumAllocated(array $payments): float
    {
        return round(array_sum(array_map(fn ($payment) => (float) $payment->amount_paid, $payments)), 2);
    }

    private function sumChange(array $payments): float
    {
        return round(array_sum(array_map(fn ($payment) => (float) $payment->change_amount, $payments)), 2);
    }

    private function loadPaymentMethods(array $payments): array
    {
        return collect($payments)->map(fn ($payment) => $payment->load('paymentMethod'))->all();
    }
}
