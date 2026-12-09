<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Sale;
use App\Models\User;
use App\Services\CustomerLedgerService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Customer $customer;

    private PaymentService $paymentService;

    private CustomerLedgerService $ledgerService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->actingAs($this->user);

        $this->customer = Customer::create([
            'name' => 'Test Customer',
            'notes' => null,
            'is_active' => true,
        ]);

        $this->paymentService = app(PaymentService::class);

        $this->ledgerService = app(CustomerLedgerService::class);
    }

    private function createSale(
        ?Customer $customer,
        float $amount
    ): Sale {
        $sale = Sale::create([
            'sale_number' => 'SALE-' . uniqid(),
            'customer_id' => $customer?->id,
            'created_by' => $this->user->id,
            'sold_at' => now(),
            'subtotal' => $amount,
            'discount' => 0,
            'total_amount' => $amount,
            'status' => 'completed',
            'notes' => null,
        ]);

        if ($customer) {
            \Illuminate\Support\Facades\DB::transaction(
                fn () => $this->ledgerService->recordSaleDebit(
                    $customer,
                    $sale
                )
            );
        }

        return $sale;
    }

    private function createDeposit(
        Customer $customer,
        float $amount,
        string $method = 'cash'
    ): Payment {
        return $this->paymentService->recordDeposit(
            $customer,
            [
                'amount' => $amount,
                'payment_method' => $method,
            ]
        );
    }

    public function test_customer_deposit_can_be_recorded(): void
    {
        $payment = $this->createDeposit(
            $this->customer,
            10000
        );

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'customer_id' => $this->customer->id,
            'payment_type' => 'deposit',
            'payment_method' => 'cash',
            'amount' => 10000,
        ]);

        $this->assertEquals(
            -10000,
            $this->ledgerService->getBalance($this->customer)
        );
    }

    public function test_customer_deposit_can_be_received_through_momo(): void
    {
        $payment = $this->createDeposit(
            $this->customer,
            15000,
            'momo'
        );

        $this->assertEquals('momo', $payment->payment_method);

        $this->assertEquals(
            -15000,
            $this->ledgerService->getBalance($this->customer)
        );
    }

    public function test_cash_payment_can_be_recorded_for_a_sale(): void
    {
        $sale = $this->createSale($this->customer, 10000);

        $result = $this->paymentService->processSalePayments(
            $sale,
            [
                [
                    'amount' => 4000,
                    'payment_method' => 'cash',
                ],
            ]
        );

        $this->assertEquals(4000, $result['new_payments_received']);
        $this->assertEquals(4000, $result['total_paid']);
        $this->assertEquals(6000, $result['outstanding_balance']);

        $this->assertDatabaseHas('payments', [
            'sale_id' => $sale->id,
            'payment_type' => 'sale_payment',
            'payment_method' => 'cash',
            'amount' => 4000,
        ]);

        $this->assertEquals(
            6000,
            $this->ledgerService->getBalance($this->customer)
        );
    }

    public function test_momo_payment_can_be_recorded_for_a_sale(): void
    {
        $sale = $this->createSale($this->customer, 10000);

        $result = $this->paymentService->processSalePayments(
            $sale,
            [
                [
                    'amount' => 6000,
                    'payment_method' => 'momo',
                    'reference' => 'MOMO12345',
                ],
            ]
        );

        $this->assertEquals(4000, $result['outstanding_balance']);

        $this->assertDatabaseHas('payments', [
            'sale_id' => $sale->id,
            'payment_method' => 'momo',
            'reference' => 'MOMO12345',
            'amount' => 6000,
        ]);
    }

    public function test_split_payment_can_use_cash_and_momo(): void
    {
        $sale = $this->createSale($this->customer, 10000);

        $result = $this->paymentService->processSalePayments(
            $sale,
            [
                [
                    'amount' => 5000,
                    'payment_method' => 'cash',
                ],
                [
                    'amount' => 3000,
                    'payment_method' => 'momo',
                ],
            ]
        );

        $this->assertEquals(8000, $result['total_paid']);
        $this->assertEquals(2000, $result['outstanding_balance']);

        $this->assertDatabaseCount('payments', 2);

        $this->assertDatabaseCount('payment_allocations', 2);
    }

    public function test_partial_payment_leaves_outstanding_balance(): void
    {
        $sale = $this->createSale($this->customer, 20000);

        $result = $this->paymentService->processSalePayments(
            $sale,
            [
                [
                    'amount' => 7000,
                    'payment_method' => 'cash',
                ],
            ]
        );

        $this->assertEquals(13000, $result['outstanding_balance']);

        $this->assertEquals(
            13000,
            $this->paymentService->getOutstandingBalance($sale)
        );
    }

    public function test_sale_can_remain_unpaid_as_credit(): void
    {
        $sale = $this->createSale($this->customer, 12000);

        $result = $this->paymentService->processSalePayments($sale);

        $this->assertEquals(0, $result['total_paid']);
        $this->assertEquals(12000, $result['outstanding_balance']);

        $this->assertDatabaseCount('payments', 0);

        $this->assertEquals(
            12000,
            $this->ledgerService->getBalance($this->customer)
        );
    }

    public function test_customer_prepaid_balance_can_be_applied_to_sale(): void
    {
        $this->createDeposit($this->customer, 10000);

        $sale = $this->createSale($this->customer, 6000);

        $result = $this->paymentService->processSalePayments(
            $sale,
            [],
            6000
        );

        $this->assertEquals(6000, $result['prepaid_applied']);
        $this->assertEquals(0, $result['outstanding_balance']);

        $this->assertDatabaseHas('payment_allocations', [
            'sale_id' => $sale->id,
            'amount' => 6000,
        ]);

        // Applying the deposit must not create a second payment.
        $this->assertDatabaseCount('payments', 1);

        // The remaining prepaid credit is RWF 4,000.
        $this->assertEquals(
            -4000,
            $this->ledgerService->getBalance($this->customer)
        );
    }

    public function test_customer_can_combine_prepaid_credit_and_new_payment(): void
    {
        $this->createDeposit($this->customer, 10000);

        $sale = $this->createSale($this->customer, 12000);

        $result = $this->paymentService->processSalePayments(
            $sale,
            [
                [
                    'amount' => 3000,
                    'payment_method' => 'momo',
                ],
            ],
            9000
        );

        $this->assertEquals(9000, $result['prepaid_applied']);
        $this->assertEquals(3000, $result['new_payments_received']);
        $this->assertEquals(12000, $result['total_paid']);
        $this->assertEquals(0, $result['outstanding_balance']);

        // One deposit and one new MOMO payment.
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_customer_cannot_apply_more_prepaid_credit_than_available(): void
    {
        $this->createDeposit($this->customer, 5000);

        $sale = $this->createSale($this->customer, 10000);

        $this->expectException(ValidationException::class);

        $this->paymentService->processSalePayments(
            $sale,
            [],
            6000
        );
    }

    public function test_sale_cannot_be_overpaid(): void
    {
        $sale = $this->createSale($this->customer, 10000);

        $this->expectException(ValidationException::class);

        $this->paymentService->processSalePayments(
            $sale,
            [
                [
                    'amount' => 12000,
                    'payment_method' => 'cash',
                ],
            ]
        );
    }

    public function test_invalid_payment_method_is_rejected(): void
    {
        $sale = $this->createSale($this->customer, 10000);

        $this->expectException(ValidationException::class);

        $this->paymentService->processSalePayments(
            $sale,
            [
                [
                    'amount' => 5000,
                    'payment_method' => 'cheque',
                ],
            ]
        );
    }

    public function test_zero_payment_amount_is_rejected(): void
    {
        $sale = $this->createSale($this->customer, 10000);

        $this->expectException(ValidationException::class);

        $this->paymentService->processSalePayments(
            $sale,
            [
                [
                    'amount' => 0,
                    'payment_method' => 'cash',
                ],
            ]
        );
    }

    public function test_negative_payment_amount_is_rejected(): void
    {
        $sale = $this->createSale($this->customer, 10000);

        $this->expectException(ValidationException::class);

        $this->paymentService->processSalePayments(
            $sale,
            [
                [
                    'amount' => -1000,
                    'payment_method' => 'cash',
                ],
            ]
        );
    }

    public function test_invalid_deposit_payment_method_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->paymentService->recordDeposit(
            $this->customer,
            [
                'amount' => 5000,
                'payment_method' => 'cheque',
            ]
        );
    }

    public function test_walk_in_sale_can_receive_payment_without_customer_ledger(): void
    {
        $sale = $this->createSale(null, 10000);

        $result = $this->paymentService->processSalePayments(
            $sale,
            [
                [
                    'amount' => 10000,
                    'payment_method' => 'cash',
                ],
            ]
        );

        $this->assertEquals(0, $result['outstanding_balance']);

        $this->assertDatabaseHas('payments', [
            'sale_id' => $sale->id,
            'customer_id' => null,
            'payment_type' => 'sale_payment',
            'amount' => 10000,
        ]);

        $this->assertDatabaseCount('customer_ledger_entries', 0);
    }

    public function test_failed_split_payment_rolls_back_all_payment_records(): void
    {
        $sale = $this->createSale($this->customer, 10000);

        try {
            $this->paymentService->processSalePayments(
                $sale,
                [
                    [
                        'amount' => 3000,
                        'payment_method' => 'cash',
                    ],
                    [
                        'amount' => 2000,
                        'payment_method' => 'invalid',
                    ],
                ]
            );

            $this->fail('Expected payment validation to fail.');
        } catch (ValidationException) {
            // Expected.
        }

        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('payment_allocations', 0);

        $this->assertEquals(
            10000,
            $this->ledgerService->getBalance($this->customer)
        );
    }

    public function test_prepaid_deposit_cannot_be_allocated_twice(): void
    {
        $this->createDeposit($this->customer, 10000);

        $firstSale = $this->createSale($this->customer, 7000);

        $this->paymentService->processSalePayments(
            $firstSale,
            [],
            7000
        );

        $secondSale = $this->createSale($this->customer, 5000);

        $this->expectException(ValidationException::class);

        $this->paymentService->processSalePayments(
            $secondSale,
            [],
            5000
        );
    }
}