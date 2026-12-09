<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Sale;
use App\Models\User;
use App\Services\CustomerLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use App\Models\Payment;

use Illuminate\Validation\ValidationException;


class CustomerLedgerServiceTest extends TestCase
{
    use RefreshDatabase;

    protected CustomerLedgerService $ledgerService;

    protected User $user;

    protected Customer $customer;

    protected Sale $sale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->actingAs($this->user);

        $this->ledgerService = app(CustomerLedgerService::class);

        $this->customer = Customer::create([
            'name' => 'Ledger Test Customer',
            'notes' => 'Customer for ledger tests.',
            'is_active' => true,
        ]);

        $this->sale = Sale::create([
            'sale_number' => 'LEDGER-TEST-001',
            'customer_id' => $this->customer->id,
            'created_by' => $this->user->id,
            'sold_at' => now(),
            'subtotal' => 50000,
            'discount' => 0,
            'total_amount' => 50000,
            'status' => 'completed',
        ]);
    }

    public function test_sale_creates_customer_debit_entry(): void
    {
        $entry = DB::transaction(
            fn () => $this->ledgerService->recordSaleDebit(
                $this->customer,
                $this->sale
            )
        );

        $this->assertDatabaseHas('customer_ledger_entries', [
            'id' => $entry->id,
            'customer_id' => $this->customer->id,
            'sale_id' => $this->sale->id,
            'entry_type' => 'sale',
            'debit' => 50000,
            'credit' => 0,
        ]);

        $this->assertEquals(50000, $this->ledgerService->getBalance(
            $this->customer
        ));
    }

    public function test_customer_deposit_creates_credit_entry(): void
    {
        DB::transaction(
            fn () => $this->ledgerService->recordSaleDebit(
                $this->customer,
                $this->sale
            )
        );

        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'payment_type' => 'deposit',
            'payment_method' => 'cash',
            'amount' => 30000,
            'paid_at' => now(),
            'reference' => 'DEP-001',
        ]);

        $entry = DB::transaction(
            fn () => $this->ledgerService->recordDeposit(
                $this->customer,
                $payment
            )
        );

        $this->assertDatabaseHas('customer_ledger_entries', [
            'id' => $entry->id,
            'customer_id' => $this->customer->id,
            'payment_id' => $payment->id,
            'entry_type' => 'deposit',
            'debit' => 0,
            'credit' => 30000,
        ]);

        $this->assertEquals(
            20000,
            $this->ledgerService->getBalance($this->customer)
        );
    }

    public function test_sale_payment_creates_credit_entry(): void
    {
        DB::transaction(
            fn () => $this->ledgerService->recordSaleDebit(
                $this->customer,
                $this->sale
            )
        );

        $payment = Payment::create([
            'sale_id' => $this->sale->id,
            'customer_id' => $this->customer->id,
            'payment_type' => 'sale_payment',
            'payment_method' => 'momo',
            'amount' => 20000,
            'paid_at' => now(),
            'reference' => 'MOMO-001',
        ]);

        $entry = DB::transaction(
            fn () => $this->ledgerService->recordSalePayment(
                $this->customer,
                $payment
            )
        );

        $this->assertDatabaseHas('customer_ledger_entries', [
            'id' => $entry->id,
            'customer_id' => $this->customer->id,
            'sale_id' => $this->sale->id,
            'payment_id' => $payment->id,
            'entry_type' => 'payment',
            'debit' => 0,
            'credit' => 20000,
        ]);

        $this->assertEquals(
            30000,
            $this->ledgerService->getBalance($this->customer)
        );
    }

    public function test_customer_can_have_negative_balance(): void
    {
        DB::transaction(
            fn () => $this->ledgerService->recordSaleDebit(
                $this->customer,
                $this->sale
            )
        );
        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'payment_type' => 'deposit',
            'payment_method' => 'cash',
            'amount' => 70000,
            'paid_at' => now(),
        ]);

        DB::transaction(
            fn () => $this->ledgerService->recordDeposit(
                $this->customer,
                $payment
            )
        );

        $this->assertEquals(
            -20000,
            $this->ledgerService->getBalance($this->customer)
        );
    }

    public function test_deposit_rejects_payment_belonging_to_another_customer(): void
    {
        $anotherCustomer = Customer::create([
            'name' => 'Another Customer',
            'is_active' => true,
        ]);

        $payment = Payment::create([
            'customer_id' => $anotherCustomer->id,
            'payment_type' => 'deposit',
            'payment_method' => 'cash',
            'amount' => 10000,
            'paid_at' => now(),
        ]);

        try {
            DB::transaction(
                fn () => $this->ledgerService->recordDeposit(
                    $this->customer,
                    $payment
                )
            );

            $this->fail('Expected validation exception was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'payment',
                $exception->errors()
            );
        }

        $this->assertDatabaseMissing('customer_ledger_entries', [
            'payment_id' => $payment->id,
        ]);
    }

    public function test_sale_payment_rejects_payment_belonging_to_another_customer(): void
    {
        $anotherCustomer = Customer::create([
            'name' => 'Another Customer',
            'is_active' => true,
        ]);

        $payment = Payment::create([
            'sale_id' => $this->sale->id,
            'customer_id' => $anotherCustomer->id,
            'payment_type' => 'sale_payment',
            'payment_method' => 'cash',
            'amount' => 10000,
            'paid_at' => now(),
        ]);

        $this->expectException(ValidationException::class);

        DB::transaction(
            fn () => $this->ledgerService->recordSalePayment(
                $this->customer,
                $payment
            )
        );
    }

    public function test_customer_balance_combines_debits_and_credits(): void
    {
        $deposit = Payment::create([
            'customer_id' => $this->customer->id,
            'payment_type' => 'deposit',
            'payment_method' => 'cash',
            'amount' => 10000,
            'paid_at' => now(),
        ]);

        $salePayment = Payment::create([
            'sale_id' => $this->sale->id,
            'customer_id' => $this->customer->id,
            'payment_type' => 'sale_payment',
            'payment_method' => 'momo',
            'amount' => 15000,
            'paid_at' => now(),
        ]);

        DB::transaction(function () use ($deposit, $salePayment) {
            $this->ledgerService->recordSaleDebit(
                $this->customer,
                $this->sale
            );

            $this->ledgerService->recordDeposit(
                $this->customer,
                $deposit
            );

            $this->ledgerService->recordSalePayment(
                $this->customer,
                $salePayment
            );
        });

        $this->assertEquals(
            25000,
            $this->ledgerService->getBalance($this->customer)
        );
    }

    public function test_duplicate_sale_debit_is_rejected(): void
    {
        DB::transaction(function () {
            $this->ledgerService->recordSaleDebit(
                $this->customer,
                $this->sale
            );
        });

        $this->expectException(ValidationException::class);

        DB::transaction(function () {
            $this->ledgerService->recordSaleDebit(
                $this->customer,
                $this->sale
            );
        });
    }

    public function test_duplicate_payment_ledger_entry_is_rejected(): void
    {
        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'payment_type' => 'deposit',
            'payment_method' => 'cash',
            'amount' => 10000,
            'paid_at' => now(),
        ]);

        DB::transaction(function () use ($payment) {
            $this->ledgerService->recordDeposit(
                $this->customer,
                $payment
            );
        });

        $this->expectException(ValidationException::class);

        DB::transaction(function () use ($payment) {
            $this->ledgerService->recordDeposit(
                $this->customer,
                $payment
            );
        });
    }

    public function test_available_credit_is_zero_when_customer_owes_money(): void
    {
        DB::transaction(function () {
            $this->ledgerService->recordSaleDebit(
                $this->customer,
                $this->sale
            );
        });

        $this->assertEquals(
            0,
            $this->ledgerService->getAvailableCredit($this->customer)
        );
    }

    public function test_available_credit_returns_customer_prepaid_balance(): void
    {
        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'payment_type' => 'deposit',
            'payment_method' => 'cash',
            'amount' => 70000,
            'paid_at' => now(),
        ]);

        DB::transaction(function () use ($payment) {
            $this->ledgerService->recordDeposit(
                $this->customer,
                $payment
            );
        });

        $this->assertEquals(
            70000,
            $this->ledgerService->getAvailableCredit($this->customer)
        );
    }


}