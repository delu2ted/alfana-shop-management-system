<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private CustomerLedgerService $ledgerService
    ) {}

    /**
     * Record money received as a customer deposit.
     */
    public function recordDeposit(
        Customer $customer,
        array $data
    ): Payment {
        return DB::transaction(function () use ($customer, $data) {
            $customer = Customer::query()
                ->whereKey($customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$customer->is_active) {
                throw ValidationException::withMessages([
                    'customer' => 'This customer is inactive.',
                ]);
            }

            $amount = $this->validateAmount($data['amount'] ?? null);

            $method = $data['payment_method'] ?? null;

            if (!in_array($method, ['cash', 'momo'], true)) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Payment method must be cash or MOMO.',
                ]);
            }

            $payment = Payment::create([
                'sale_id' => null,
                'customer_id' => $customer->id,
                'payment_type' => 'deposit',
                'payment_method' => $method,
                'amount' => $amount,
                'paid_at' => $data['paid_at'] ?? now(),
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->ledgerService->recordDeposit(
                $customer,
                $payment
            );

            ActivityLogger::log(
                'customer_deposit_recorded',
                "Customer deposit recorded: {$amount} RWF",
                $payment,
                [
                    'customer_id' => $customer->id,
                    'payment_method' => $method,
                ]
            );

            return $payment->load('customer');
        });
    }

    /**
     * Process payments for a sale.
     *
     * Supports:
     * - Cash payments
     * - MOMO payments
     * - Split payments
     * - Partial payments
     * - Customer prepaid balances
     */
    public function processSalePayments(
        Sale $sale,
        array $payments = [],
        float $prepaidAmount = 0
    ): array {
        return DB::transaction(function () use (
            $sale,
            $payments,
            $prepaidAmount
        ) {
            $sale = Sale::query()
                ->whereKey($sale->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sale->status !== 'completed') {
                throw ValidationException::withMessages([
                    'sale' => 'Payments can only be recorded for completed sales.',
                ]);
            }

            $alreadyAllocated = (float) PaymentAllocation::query()
                ->where('sale_id', $sale->id)
                ->sum('amount');

            $outstanding = round(
                (float) $sale->total_amount - $alreadyAllocated,
                2
            );

            if ($outstanding <= 0) {
                throw ValidationException::withMessages([
                    'sale' => 'This sale has already been fully paid.',
                ]);
            }

            $prepaidAmount = $this->validateNonNegativeAmount(
                $prepaidAmount,
                'prepaid_amount'
            );

            $totalNewPayments = 0;

            foreach ($payments as $paymentData) {
                $totalNewPayments += $this->validateAmount(
                    $paymentData['amount'] ?? null
                );
            }

            $totalToApply = round(
                $prepaidAmount + $totalNewPayments,
                2
            );

            if ($totalToApply > $outstanding) {
                throw ValidationException::withMessages([
                    'payments' => 'The total payment exceeds the outstanding sale balance.',
                ]);
            }

            $createdPayments = [];
            $allocations = [];

            /*
             * Apply the customer's existing prepaid balance.
             */
            if ($prepaidAmount > 0) {
                if (!$sale->customer_id) {
                    throw ValidationException::withMessages([
                        'prepaid_amount' => 'Walk-in sales cannot use customer prepaid balances.',
                    ]);
                }

                $customer = Customer::query()
                    ->whereKey($sale->customer_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $availableCredit = $this->getAvailableCredit($customer, $sale);

                if ($prepaidAmount > $availableCredit) {
                    throw ValidationException::withMessages([
                        'prepaid_amount' => 'The customer does not have sufficient available prepaid credit.',
                    ]);
                }

                $depositAllocations = $this->allocateCustomerDeposits(
                    $customer,
                    $sale,
                    $prepaidAmount
                );

                $allocations = array_merge(
                    $allocations,
                    $depositAllocations
                );
            }

            /*
             * Record new cash/MOMO payments.
             */
            foreach ($payments as $paymentData) {
                $amount = $this->validateAmount(
                    $paymentData['amount'] ?? null
                );

                $method = $paymentData['payment_method'] ?? null;

                if (!in_array($method, ['cash', 'momo'], true)) {
                    throw ValidationException::withMessages([
                        'payment_method' => 'Payment method must be cash or MOMO.',
                    ]);
                }

                $payment = Payment::create([
                    'sale_id' => $sale->id,
                    'customer_id' => $sale->customer_id,
                    'payment_type' => 'sale_payment',
                    'payment_method' => $method,
                    'amount' => $amount,
                    'paid_at' => $paymentData['paid_at'] ?? now(),
                    'reference' => $paymentData['reference'] ?? null,
                    'notes' => $paymentData['notes'] ?? null,
                ]);

                $allocation = PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'sale_id' => $sale->id,
                    'amount' => $amount,
                ]);

                if ($sale->customer_id) {
                    $customer = Customer::query()
                        ->whereKey($sale->customer_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $this->ledgerService->recordSalePayment(
                        $customer,
                        $payment
                    );
                }

                $createdPayments[] = $payment;
                $allocations[] = $allocation;
            }

            ActivityLogger::log(
                'sale_payment_processed',
                "Payments processed for sale {$sale->sale_number}",
                $sale,
                [
                    'prepaid_applied' => $prepaidAmount,
                    'new_payments_received' => $totalNewPayments,
                    'total_applied' => $totalToApply,
                ]
            );

            return [
                'payments' => $createdPayments,
                'allocations' => $allocations,
                'prepaid_applied' => $prepaidAmount,
                'new_payments_received' => $totalNewPayments,
                'total_paid' => round(
                    $alreadyAllocated + $totalToApply,
                    2
                ),
                'outstanding_balance' => round(
                    $outstanding - $totalToApply,
                    2
                ),
            ];
        });
    }

    /**
     * Calculate available customer prepaid credit.
     *
     * This is limited by both:
     * - The customer's net ledger credit.
     * - The remaining unallocated amount of actual deposits.
     */
    public function getAvailableCredit(
    Customer $customer,
    ?Sale $sale = null
    ): float {
        $ledgerCredit = $this->ledgerService->getAvailableCredit($customer);

        /*
        * When checking credit for a sale, add back that sale's debit.
        * This prevents the current sale from reducing the credit
        * available to pay for itself.
        */
        if ($sale && $sale->customer_id === $customer->id) {
            $ledgerCredit = round(
                $ledgerCredit + (float) $sale->total_amount,
                2
            );
        }

        $deposits = Payment::query()
            ->where('customer_id', $customer->id)
            ->where('payment_type', 'deposit')
            ->get(['id', 'amount']);

        $depositIds = $deposits->pluck('id');

        $allocated = PaymentAllocation::query()
            ->whereIn('payment_id', $depositIds)
            ->sum('amount');

        $depositTotal = (float) $deposits->sum('amount');

        $unallocatedDeposits = max(
            0,
            round($depositTotal - (float) $allocated, 2)
        );

        return min(
            max(0, $ledgerCredit),
            $unallocatedDeposits
        );
    }

    /**
     * Calculate outstanding balance for a sale.
     */
    public function getOutstandingBalance(Sale $sale): float
    {
        $allocated = PaymentAllocation::query()
            ->where('sale_id', $sale->id)
            ->sum('amount');

        return max(
            0,
            round(
                (float) $sale->total_amount - (float) $allocated,
                2
            )
        );
    }

    /**
     * Allocate existing customer deposits to a sale.
     */
    private function allocateCustomerDeposits(
        Customer $customer,
        Sale $sale,
        float $amount
    ): array {
        $remaining = $amount;
        $allocations = [];

        $deposits = Payment::query()
            ->where('customer_id', $customer->id)
            ->where('payment_type', 'deposit')
            ->orderBy('paid_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($deposits as $deposit) {
            if ($remaining <= 0) {
                break;
            }

            $alreadyAllocated = (float) PaymentAllocation::query()
                ->where('payment_id', $deposit->id)
                ->sum('amount');

            $available = round(
                (float) $deposit->amount - $alreadyAllocated,
                2
            );

            if ($available <= 0) {
                continue;
            }

            $allocationAmount = min($remaining, $available);

            $allocation = PaymentAllocation::create([
                'payment_id' => $deposit->id,
                'sale_id' => $sale->id,
                'amount' => $allocationAmount,
            ]);

            $allocations[] = $allocation;

            $remaining = round(
                $remaining - $allocationAmount,
                2
            );
        }

        if ($remaining > 0) {
            throw ValidationException::withMessages([
                'prepaid_amount' => 'There are insufficient unallocated deposits.',
            ]);
        }

        return $allocations;
    }

    private function validateAmount(mixed $amount): float
    {
        if (
            !is_numeric($amount) ||
            !is_finite((float) $amount) ||
            (float) $amount <= 0
        ) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount must be a positive number.',
            ]);
        }

        return round((float) $amount, 2);
    }

    private function validateNonNegativeAmount(
        mixed $amount,
        string $field
    ): float {
        if (
            !is_numeric($amount) ||
            !is_finite((float) $amount) ||
            (float) $amount < 0
        ) {
            throw ValidationException::withMessages([
                $field => 'Amount must be zero or greater.',
            ]);
        }

        return round((float) $amount, 2);
    }
}