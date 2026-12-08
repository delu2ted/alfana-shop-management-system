<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Payment;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CustomerLedgerService
{
    /**
     * Record a customer's purchase as a debit.
     */
    public function recordSaleDebit(Customer $customer, Sale $sale): CustomerLedgerEntry
    {
        $this->ensureTransaction();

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

        if ($payment->customer_id !== $customer->id) {
            throw ValidationException::withMessages([
                'payment' => 'The payment does not belong to this customer.',
            ]);
        }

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

        if ($payment->customer_id !== $customer->id) {
            throw ValidationException::withMessages([
                'payment' => 'The payment does not belong to this customer.',
            ]);
        }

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
     * Negative balance = customer has a credit balance.
     */
    public function getBalance(Customer $customer): float
    {
        $totals = $customer->ledgerEntries()
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit')
            ->selectRaw('COALESCE(SUM(credit), 0) as total_credit')
            ->first();

        return round(
            (float) $totals->total_debit - (float) $totals->total_credit,
            2
        );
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
