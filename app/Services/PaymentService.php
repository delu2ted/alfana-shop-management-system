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
        private CustomerLedgerService $customerLedgerService
    ) {}

    /**
     * Record a customer deposit.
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

            $amount = $this->validateAmount($data['amount'] ?? null);

            $method = $this->validateMethod(
                $data['payment_method'] ?? null
            );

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

            $this->customerLedgerService->recordDeposit(
                $customer,
                $payment
            );

            return $payment->load('customer');
        });
    }

    /**
     * Process payments for a sale.
     *
     * This method provides the interface used by SalesService
     * and PaymentServiceTest.
     */
    public function processSalePayments(
        Sale $sale,
        array $payments = [],
        float $prepaidAmount = 0
    ): array {
        return $this->processSaleCheckout($sale, [
            'payments' => $payments,
            'prepaid_amount' => $prepaidAmount,
        ]);
    }

    /**
     * Process all payments submitted for a sale.
     *
     * Deposits are allocated first, followed by new payments.
     * Any remaining amount becomes customer credit.
     */
    public function processSaleCheckout(
        Sale $sale,
        array $data = []
    ): array {
        return DB::transaction(function () use ($sale, $data) {

            $sale = Sale::query()
                ->whereKey($sale->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sale->status !== 'completed') {
                throw ValidationException::withMessages([
                    'payment' => 'Payments cannot be recorded for this sale.',
                ]);
            }

            $total = round((float) $sale->total_amount, 2);

            $alreadyPaid = round(
                (float) PaymentAllocation::where('sale_id', $sale->id)
                    ->sum('amount'),
                2
            );

            $remaining = round($total - $alreadyPaid, 2);

            if ($remaining < 0) {
                throw ValidationException::withMessages([
                    'payment' => 'Existing allocations exceed the sale total.',
                ]);
            }

            $prepaidAmount = $this->validateNonNegativeAmount(
                $data['prepaid_amount'] ?? 0,
                'prepaid_amount'
            );

            $payments = $data['payments'] ?? [];

            if (!is_array($payments)) {
                throw ValidationException::withMessages([
                    'payments' => 'Invalid payment information.',
                ]);
            }

            if ($sale->customer_id === null && $prepaidAmount > 0) {
                throw ValidationException::withMessages([
                    'prepaid_amount' => 'Prepaid balances require a registered customer.',
                ]);
            }

            if ($prepaidAmount > $remaining) {
                throw ValidationException::withMessages([
                    'prepaid_amount' => 'Prepaid amount cannot exceed the outstanding sale amount.',
                ]);
            }

            $allocations = [];

            /*
             * Apply customer prepaid balance.
             */
            if ($prepaidAmount > 0) {

                $customer = Customer::query()
                    ->whereKey($sale->customer_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $availableCredit = $this->getAvailableDepositCredit(
                    $customer
                );

                if ($prepaidAmount > $availableCredit) {
                    throw ValidationException::withMessages([
                        'prepaid_amount' => 'The customer does not have sufficient available prepaid balance.',
                    ]);
                }

                $depositAllocations = $this->allocateDeposits(
                    $customer,
                    $sale,
                    $prepaidAmount
                );

                $allocations = array_merge(
                    $allocations,
                    $depositAllocations
                );

                $remaining = round(
                    $remaining - $prepaidAmount,
                    2
                );
            }

            /*
             * Record new cash and MOMO payments.
             */
            $newPaymentTotal = 0;

            foreach ($payments as $index => $paymentData) {

                if (!is_array($paymentData)) {
                    throw ValidationException::withMessages([
                        "payments.{$index}" => 'Invalid payment entry.',
                    ]);
                }

                $amount = $this->validateAmount(
                    $paymentData['amount'] ?? null
                );

                $method = $this->validateMethod(
                    $paymentData['payment_method'] ?? null
                );

                $newPaymentTotal = round(
                    $newPaymentTotal + $amount,
                    2
                );
            }

            if ($newPaymentTotal > $remaining) {
                throw ValidationException::withMessages([
                    'payments' => 'Payments cannot exceed the outstanding sale amount.',
                ]);
            }

            foreach ($payments as $paymentData) {

                $amount = round(
                    (float) $paymentData['amount'],
                    2
                );

                $payment = Payment::create([
                    'sale_id' => $sale->id,
                    'customer_id' => $sale->customer_id,
                    'payment_type' => 'sale_payment',
                    'payment_method' => $paymentData['payment_method'],
                    'amount' => $amount,
                    'paid_at' => $paymentData['paid_at'] ?? now(),
                    'reference' => $paymentData['reference'] ?? null,
                    'notes' => $paymentData['notes'] ?? null,
                ]);

                PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'sale_id' => $sale->id,
                    'amount' => $amount,
                ]);

                if ($sale->customer_id !== null) {

                    $customer = Customer::query()
                        ->whereKey($sale->customer_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $this->customerLedgerService->recordSalePayment(
                        $customer,
                        $payment
                    );
                }

                $allocations[] = $payment;
            }

            $remaining = round(
                $remaining - $newPaymentTotal,
                2
            );

            return [
                'sale_id' => $sale->id,
                'total_amount' => $total,

                'previously_paid' => $alreadyPaid,
                'prepaid_applied' => $prepaidAmount,

                'new_payments' => $newPaymentTotal,
                'new_payments_received' => $newPaymentTotal,

                'total_paid' => round(
                    $alreadyPaid + $prepaidAmount + $newPaymentTotal,
                    2
                ),

                'outstanding_balance' => max(0, $remaining),

                'allocations' => $allocations,
            ];
        });
    }

    /**
     * Calculate the outstanding balance for a sale.
     */
    public function getOutstandingBalance(Sale $sale): float
    {
        $total = (float) $sale->total_amount;

        $paid = (float) PaymentAllocation::query()
            ->where('sale_id', $sale->id)
            ->sum('amount');

        return max(0, round($total - $paid, 2));
    }

    /**
     * Calculate available customer deposit funds.
     */
    public function getAvailableDepositCredit(
        Customer $customer
    ): float {

        $ledgerCredit = $this->customerLedgerService
            ->getAvailableCredit($customer);

        $depositPayments = Payment::query()
            ->where('customer_id', $customer->id)
            ->where('payment_type', 'deposit')
            ->get();

        $unallocatedDeposits = 0;

        foreach ($depositPayments as $payment) {

            $allocated = (float) $payment->allocations()
                ->sum('amount');

            $unallocatedDeposits += max(
                0,
                (float) $payment->amount - $allocated
            );
        }

        return round(
            min($ledgerCredit, $unallocatedDeposits),
            2
        );
    }

    /**
     * Allocate existing customer deposits to a sale.
     */
    private function allocateDeposits(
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

            $allocated = (float) $deposit->allocations()
                ->sum('amount');

            $available = round(
                (float) $deposit->amount - $allocated,
                2
            );

            if ($available <= 0) {
                continue;
            }

            $allocationAmount = round(
                min($available, $remaining),
                2
            );

            PaymentAllocation::create([
                'payment_id' => $deposit->id,
                'sale_id' => $sale->id,
                'amount' => $allocationAmount,
            ]);

            $allocations[] = [
                'payment_id' => $deposit->id,
                'amount' => $allocationAmount,
            ];

            $remaining = round(
                $remaining - $allocationAmount,
                2
            );
        }

        if ($remaining > 0) {
            throw ValidationException::withMessages([
                'prepaid_amount' => 'Unable to allocate the requested prepaid amount.',
            ]);
        }

        return $allocations;
    }

    private function validateAmount(mixed $value): float
    {
        if (
            !is_numeric($value) ||
            !is_finite((float) $value) ||
            (float) $value <= 0
        ) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount must be greater than zero.',
            ]);
        }

        return round((float) $value, 2);
    }

    private function validateNonNegativeAmount(
        mixed $value,
        string $field
    ): float {

        if (
            !is_numeric($value) ||
            !is_finite((float) $value) ||
            (float) $value < 0
        ) {
            throw ValidationException::withMessages([
                $field => 'Amount must be zero or greater.',
            ]);
        }

        return round((float) $value, 2);
    }

    private function validateMethod(mixed $method): string
    {
        if (!in_array($method, ['cash', 'momo'], true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Select cash or MOMO as the payment method.',
            ]);
        }

        return $method;
    }
}