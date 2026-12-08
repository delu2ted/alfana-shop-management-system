<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
use App\Services\SalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use App\Models\StockBatch;
use App\Models\Customer;


class SalesServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Product $product;
    protected ProductUnit $pieceUnit;
    protected ProductUnit $boxUnit;
    protected SalesService $salesService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->actingAs($this->user);

        $category = Category::create([
            'name' => 'Sales Test Category',
            'description' => 'Category for sales service tests.',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'category_id' => $category->id,
            'sku' => 'SALES-TEST-001',
            'name' => 'Test Sales Product',
            'track_expiry' => false,
            'low_stock_threshold' => 5,
            'current_selling_price' => 500,
            'is_active' => true,
        ]);

        $this->pieceUnit = ProductUnit::create([
            'product_id' => $this->product->id,
            'unit_name' => 'Piece',
            'conversion_factor' => 1,
            'selling_price' => 500,
            'is_base_unit' => true,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
            'is_active' => true,
        ]);

        $this->boxUnit = ProductUnit::create([
            'product_id' => $this->product->id,
            'unit_name' => 'Box',
            'conversion_factor' => 50,
            'selling_price' => 20000,
            'is_base_unit' => false,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
            'is_active' => true,
        ]);

        $this->salesService = app(SalesService::class);
    }

    private function createBatch(
        float $quantity,
        float $unitCost
    ): StockBatch {
        return StockBatch::create([
            'product_id' => $this->product->id,
            'batch_number' => 'SALES-BATCH-' . uniqid(),
            'received_date' => now()->toDateString(),
            'expiry_date' => null,
            'initial_quantity' => $quantity,
            'remaining_quantity' => $quantity,
            'unit_cost' => $unitCost,
        ]);
    }

    public function test_box_quantity_is_converted_into_base_units(): void
    {
        $items = [
            [
                'product_id' => $this->product->id,
                'product_unit_id' => $this->boxUnit->id,
                'quantity' => 2,
            ],
        ];

        $preparedItems = DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );

        $this->assertEquals(2, $preparedItems[0]['quantity']);
        $this->assertEquals(50, $preparedItems[0]['conversion_factor']);
        $this->assertEquals(100, $preparedItems[0]['base_quantity']);
        $this->assertEquals(20000, $preparedItems[0]['unit_selling_price']);
        $this->assertEquals(40000, $preparedItems[0]['total_price']);
    }

    public function test_price_adjustment_records_original_price_and_reason(): void
    {
        $items = [
            [
                'product_id' => $this->product->id,
                'product_unit_id' => $this->pieceUnit->id,
                'quantity' => 4,
                'unit_selling_price' => 450,
                'price_adjustment_reason' => 'Special customer discount',
            ],
        ];

        $preparedItems = DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );

        $this->assertEquals(
            500,
            $preparedItems[0]['original_unit_selling_price']
        );

        $this->assertEquals(
            450,
            $preparedItems[0]['unit_selling_price']
        );

        $this->assertEquals(
            'Special customer discount',
            $preparedItems[0]['price_adjustment_reason']
        );

        $this->assertEquals(
            $this->user->id,
            $preparedItems[0]['price_adjusted_by']
        );

        $this->assertEquals(
            1800,
            $preparedItems[0]['total_price']
        );
    }

    public function test_price_adjustment_requires_a_reason(): void
    {
        $items = [
            [
                'product_id' => $this->product->id,
                'product_unit_id' => $this->pieceUnit->id,
                'quantity' => 2,
                'unit_selling_price' => 450,
            ],
        ];

        $this->expectException(ValidationException::class);

        DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );
    }


    public function test_default_selling_price_is_used_when_no_adjustment_is_submitted(): void
    {
        $items = [[
            'product_id' => $this->product->id,
            'product_unit_id' => $this->pieceUnit->id,
            'quantity' => 3,
        ]];

        $prepared = DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );

        $this->assertEquals(500, $prepared[0]['unit_selling_price']);
        $this->assertEquals(1500, $prepared[0]['total_price']);
        $this->assertNull($prepared[0]['original_unit_selling_price']);
        $this->assertNull($prepared[0]['price_adjustment_reason']);
        $this->assertNull($prepared[0]['price_adjusted_by']);
    }

    public function test_inactive_product_cannot_be_sold(): void
    {
        $this->product->update(['is_active' => false]);

        $items = [[
            'product_id' => $this->product->id,
            'product_unit_id' => $this->pieceUnit->id,
            'quantity' => 1,
        ]];

        $this->expectException(ValidationException::class);

        DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );
    }

    public function test_unit_belonging_to_another_product_is_rejected(): void
    {
        $otherProduct = Product::create([
            'category_id' => $this->product->category_id,
            'sku' => 'SALES-TEST-002',
            'name' => 'Another Product',
            'track_expiry' => false,
            'low_stock_threshold' => 5,
            'current_selling_price' => 1000,
            'is_active' => true,
        ]);

        $otherUnit = ProductUnit::create([
            'product_id' => $otherProduct->id,
            'unit_name' => 'Piece',
            'conversion_factor' => 1,
            'selling_price' => 1000,
            'is_base_unit' => true,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
            'is_active' => true,
        ]);

        $items = [[
            'product_id' => $this->product->id,
            'product_unit_id' => $otherUnit->id,
            'quantity' => 1,
        ]];

        $this->expectException(ValidationException::class);

        DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );
    }

    public function test_inactive_selling_unit_is_rejected(): void
    {
        $this->pieceUnit->update(['is_active' => false]);

        $items = [[
            'product_id' => $this->product->id,
            'product_unit_id' => $this->pieceUnit->id,
            'quantity' => 1,
        ]];

        $this->expectException(ValidationException::class);

        DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );
    }

    public function test_unit_not_enabled_for_sales_is_rejected(): void
    {
        $this->pieceUnit->update(['is_sale_unit' => false]);

        $items = [[
            'product_id' => $this->product->id,
            'product_unit_id' => $this->pieceUnit->id,
            'quantity' => 1,
        ]];

        $this->expectException(ValidationException::class);

        DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );
    }

    public function test_zero_quantity_is_rejected(): void
    {
        $items = [[
            'product_id' => $this->product->id,
            'product_unit_id' => $this->pieceUnit->id,
            'quantity' => 0,
        ]];

        $this->expectException(ValidationException::class);

        DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );
    }

    public function test_negative_quantity_is_rejected(): void
    {
        $items = [[
            'product_id' => $this->product->id,
            'product_unit_id' => $this->pieceUnit->id,
            'quantity' => -2,
        ]];

        $this->expectException(ValidationException::class);

        DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );
    }

    public function test_empty_sale_items_are_rejected(): void
    {
        $this->expectException(ValidationException::class);

        DB::transaction(
            fn () => $this->salesService->prepareItems([])
        );
    }

    public function test_price_adjustment_reason_cannot_exceed_500_characters(): void
    {
        $items = [[
            'product_id' => $this->product->id,
            'product_unit_id' => $this->pieceUnit->id,
            'quantity' => 1,
            'unit_selling_price' => 450,
            'price_adjustment_reason' => str_repeat('A', 501),
        ]];

        $this->expectException(ValidationException::class);

        DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );
    }

    public function test_multiple_products_can_be_prepared_in_one_sale(): void
    {
        $items = [
            [
                'product_id' => $this->product->id,
                'product_unit_id' => $this->pieceUnit->id,
                'quantity' => 2,
            ],
            [
                'product_id' => $this->product->id,
                'product_unit_id' => $this->boxUnit->id,
                'quantity' => 1,
            ],
        ];

        $prepared = DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );

        $this->assertCount(2, $prepared);
        $this->assertEquals(2, $prepared[0]['base_quantity']);
        $this->assertEquals(50, $prepared[1]['base_quantity']);
        $this->assertEquals(21000, array_sum(array_column($prepared, 'total_price')));
    }

    public function test_zero_selling_price_is_rejected(): void
    {
        $this->pieceUnit->update(['selling_price' => 0]);

        $items = [[
            'product_id' => $this->product->id,
            'product_unit_id' => $this->pieceUnit->id,
            'quantity' => 1,
        ]];

        $this->expectException(ValidationException::class);

        DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );
    }

    public function test_non_numeric_quantity_is_rejected(): void
{
    $items = [[
        'product_id' => $this->product->id,
        'product_unit_id' => $this->pieceUnit->id,
        'quantity' => 'abc',
    ]];

    $this->expectException(ValidationException::class);

    DB::transaction(
        fn () => $this->salesService->prepareItems($items)
    );
}

public function test_non_numeric_selling_price_is_rejected(): void
{
    $items = [[
        'product_id' => $this->product->id,
        'product_unit_id' => $this->pieceUnit->id,
        'quantity' => 1,
        'unit_selling_price' => 'invalid',
    ]];

    $this->expectException(ValidationException::class);

    DB::transaction(
        fn () => $this->salesService->prepareItems($items)
    );
}

public function test_negative_selling_price_is_rejected(): void
{
    $items = [[
        'product_id' => $this->product->id,
        'product_unit_id' => $this->pieceUnit->id,
        'quantity' => 1,
        'unit_selling_price' => -100,
    ]];

    $this->expectException(ValidationException::class);

    DB::transaction(
        fn () => $this->salesService->prepareItems($items)
    );
}

    public function test_invalid_product_id_is_rejected(): void
    {
        $items = [[
            'product_id' => 'invalid',
            'product_unit_id' => $this->pieceUnit->id,
            'quantity' => 1,
        ]];

        $this->expectException(ValidationException::class);

        DB::transaction(
            fn () => $this->salesService->prepareItems($items)
        );
    }

    public function test_sale_can_be_created_and_stock_is_deducted(): void
    {
        // Arrange: create 10 pieces of available stock.
        $batch = $this->createBatch(10, 300);

        // Act: sell 2 pieces.
        $sale = $this->salesService->createSale([
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_unit_id' => $this->pieceUnit->id,
                    'quantity' => 2,
                ],
            ],
            'discount' => 0,
        ]);

        // Assert: sale details.
        $this->assertDatabaseHas('sales', [
            'id' => $sale->id,
            'customer_id' => null,
            'created_by' => $this->user->id,
            'subtotal' => 1000,
            'discount' => 0,
            'total_amount' => 1000,
            'status' => 'completed',
        ]);

        $this->assertStringStartsWith('SALE-', $sale->sale_number);

        // Assert: sale item details.
        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'product_id' => $this->product->id,
            'product_unit_id' => $this->pieceUnit->id,
            'quantity' => 2,
            'base_quantity' => 2,
            'unit_selling_price' => 500,
            'total_price' => 1000,
        ]);

        // Assert: stock was deducted.
        $this->assertDatabaseHas('stock_batches', [
            'id' => $batch->id,
            'remaining_quantity' => 8,
        ]);

        // Assert: stock allocation was recorded.
        $this->assertDatabaseHas('sale_item_batch_allocations', [
            'stock_batch_id' => $batch->id,
            'quantity' => 2,
            'unit_cost' => 300,
            'total_cost' => 600,
        ]);

        // Assert: sale belongs to the authenticated cashier.
        $this->assertEquals($this->user->id, $sale->creator->id);
    }

    public function test_sale_creation_rolls_back_when_stock_is_insufficient(): void
    {
        $batch = $this->createBatch(1, 300);

        try {
            $this->salesService->createSale([
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'product_unit_id' => $this->pieceUnit->id,
                        'quantity' => 2,
                    ],
                ],
                'discount' => 0,
            ]);

            $this->fail('Expected insufficient stock exception was not thrown.');
        } catch (ValidationException $exception) {
            // Expected exception.
        }

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertDatabaseCount('sale_item_batch_allocations', 0);

        $this->assertDatabaseHas('stock_batches', [
            'id' => $batch->id,
            'remaining_quantity' => 1,
        ]);
    }

    public function test_sale_discount_is_deducted_from_subtotal(): void
    {
        $this->createBatch(10, 300);

        $sale = $this->salesService->createSale([
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_unit_id' => $this->pieceUnit->id,
                    'quantity' => 2,
                ],
            ],
            'discount' => 200,
        ]);

        $this->assertEquals(1000, $sale->subtotal);
        $this->assertEquals(200, $sale->discount);
        $this->assertEquals(800, $sale->total_amount);
    }

    public function test_negative_discount_is_rejected(): void
    {
        $this->createBatch(10, 300);

        $this->expectException(ValidationException::class);

        $this->salesService->createSale([
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_unit_id' => $this->pieceUnit->id,
                    'quantity' => 2,
                ],
            ],
            'discount' => -100,
        ]);
    }

    public function test_discount_cannot_exceed_subtotal(): void
    {
        $this->createBatch(10, 300);

        $this->expectException(ValidationException::class);

        $this->salesService->createSale([
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_unit_id' => $this->pieceUnit->id,
                    'quantity' => 2,
                ],
            ],
            'discount' => 1500,
        ]);
    }

    public function test_non_numeric_discount_is_rejected(): void
    {
        $this->createBatch(10, 300);

        $this->expectException(ValidationException::class);

        $this->salesService->createSale([
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_unit_id' => $this->pieceUnit->id,
                    'quantity' => 2,
                ],
            ],
            'discount' => 'invalid',
        ]);
    }

    public function test_sale_can_be_created_for_a_registered_customer(): void
    {
        $this->createBatch(10, 300);

        $customer = Customer::create([
            'name' => 'Test Customer',
            'notes' => 'Customer for sales testing.',
            'is_active' => true,
        ]);

        $sale = $this->salesService->createSale([
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_unit_id' => $this->pieceUnit->id,
                    'quantity' => 2,
                ],
            ],
            'discount' => 0,
        ]);

        $this->assertEquals($customer->id, $sale->customer_id);

        $this->assertDatabaseHas('sales', [
            'id' => $sale->id,
            'customer_id' => $customer->id,
        ]);
    }

    public function test_sale_cannot_be_created_for_an_inactive_customer(): void
    {
        $this->createBatch(10, 300);

        $customer = Customer::create([
            'name' => 'Inactive Customer',
            'notes' => 'Inactive customer for testing.',
            'is_active' => false,
        ]);

        $this->expectException(ValidationException::class);

        $this->salesService->createSale([
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_unit_id' => $this->pieceUnit->id,
                    'quantity' => 2,
                ],
            ],
            'discount' => 0,
        ]);
    }

    public function test_sale_rejects_nonexistent_customer(): void
    {
        $this->createBatch(10, 300);

        $this->expectException(ValidationException::class);

        $this->salesService->createSale([
            'customer_id' => 999999,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_unit_id' => $this->pieceUnit->id,
                    'quantity' => 2,
                ],
            ],
            'discount' => 0,
        ]);
    }
}