<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Payment;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerLedgerService
{
    /**
     * Record a customer's purchase as a debit.
     */
    public function recordSaleDebit(
        Customer $customer,
        Sale $sale
    ): CustomerLedgerEntry {
        $this->ensureTransaction();
        $this->lockCustomer($customer);

        if ($sale->customer_id !== $customer->id) {
            throw ValidationException::withMessages([
                'sale' => 'The sale does not belong to this customer.',
            ]);
        }

        $exists = CustomerLedgerEntry::query()
            ->where('sale_id', $sale->id)
            ->where('entry_type', 'sale')
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'sale' => 'A ledger entry already exists for this sale.',
            ]);
        }

        return CustomerLedgerEntry::create([
            'customer_id' => $customer->id,
            'sale_id' => $sale->id,
            'payment_id' => null,
            'entry_type' => 'sale',
            'debit' => $sale->total_amount,
            'credit' => 0,
            'description' => "Sale {$sale->sale_number}",
            'transaction_date' => $sale->sold_at ?? now(),
        ]);
    }

    /**
     * Record money received as a customer deposit.
     */
    public function recordDeposit(
        Customer $customer,
        Payment $payment
    ): CustomerLedgerEntry {
        $this->ensureTransaction();
        $this->lockCustomer($customer);

        if (
            $payment->customer_id !== $customer->id ||
            $payment->payment_type !== 'deposit' ||
            $payment->sale_id !== null
        ) {
            throw ValidationException::withMessages([
                'payment' => 'The payment is not a valid deposit for this customer.',
            ]);
        }

        $this->validatePaymentAmount($payment);

        $this->ensurePaymentNotRecorded($payment);

        return CustomerLedgerEntry::create([
            'customer_id' => $customer->id,
            'sale_id' => null,
            'payment_id' => $payment->id,
            'entry_type' => 'deposit',
            'debit' => 0,
            'credit' => $payment->amount,
            'description' => 'Customer deposit',
            'transaction_date' => $payment->paid_at ?? now(),
        ]);
    }

    /**
     * Record a payment made towards a sale.
     */
    public function recordSalePayment(
        Customer $customer,
        Payment $payment
    ): CustomerLedgerEntry {
        $this->ensureTransaction();
        $this->lockCustomer($customer);

        if (
            $payment->customer_id !== $customer->id ||
            $payment->payment_type !== 'sale_payment' ||
            !$payment->sale_id
        ) {
            throw ValidationException::withMessages([
                'payment' => 'The payment is not a valid sale payment for this customer.',
            ]);
        }

        $this->validatePaymentAmount($payment);

        $sale = Sale::query()
            ->whereKey($payment->sale_id)
            ->first();

        if (!$sale || $sale->customer_id !== $customer->id) {
            throw ValidationException::withMessages([
                'payment' => 'The payment is not associated with a sale belonging to this customer.',
            ]);
        }

        $this->ensurePaymentNotRecorded($payment);

        return CustomerLedgerEntry::create([
            'customer_id' => $customer->id,
            'sale_id' => $payment->sale_id,
            'payment_id' => $payment->id,
            'entry_type' => 'payment',
            'debit' => 0,
            'credit' => $payment->amount,
            'description' => 'Payment received for sale',
            'transaction_date' => $payment->paid_at ?? now(),
        ]);
    }

    /**
     * Calculate the customer's net ledger balance.
     *
     * Positive balance = customer owes money.
     * Negative balance = customer has prepaid funds.
     */
    public function getBalance(Customer $customer): float
    {
        $totals = $customer->ledgerEntries()
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit')
            ->selectRaw('COALESCE(SUM(credit), 0) as total_credit')
            ->first();

        return round(
            (float) $totals->total_debit -
            (float) $totals->total_credit,
            2
        );
    }

    /**
     * Calculate the customer's available prepaid balance.
     */
    public function getAvailableCredit(Customer $customer): float
    {
        return max(0, round(-$this->getBalance($customer), 2));
    }

    /**
     * Ensure a payment has not already been recorded in the ledger.
     */
    private function ensurePaymentNotRecorded(Payment $payment): void
    {
        $exists = CustomerLedgerEntry::query()
            ->where('payment_id', $payment->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'payment' => 'This payment has already been recorded in the customer ledger.',
            ]);
        }
    }

    /**
     * Ensure payment amount is positive.
     */
    private function validatePaymentAmount(Payment $payment): void
    {
        if (
            !is_numeric($payment->amount) ||
            !is_finite((float) $payment->amount) ||
            (float) $payment->amount <= 0
        ) {
            throw ValidationException::withMessages([
                'payment' => 'Payment amount must be greater than zero.',
            ]);
        }
    }

    /**
     * Lock the customer record during financial operations.
     */
    private function lockCustomer(Customer $customer): void
    {
        Customer::query()
            ->whereKey($customer->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Ensure financial records are written inside a transaction.
     */
    private function ensureTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException(
                'Customer ledger entries must be created inside a database transaction.'
            );
        }
    }
}