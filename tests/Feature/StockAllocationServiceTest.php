<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockBatch;
use App\Models\User;
use App\Services\StockAllocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockAllocationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Product $product;
    protected ProductUnit $unit;
    protected Sale $sale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $category = Category::create([
            'name' => 'Test Category',
            'description' => 'Category for stock allocation tests.',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'category_id' => $category->id,
            'sku' => 'TEST-001',
            'name' => 'Test Product',
            'track_expiry' => false,
            'low_stock_threshold' => 5,
            'current_selling_price' => 1000,
            'is_active' => true,
        ]);

        $this->unit = ProductUnit::create([
            'product_id' => $this->product->id,
            'unit_name' => 'Piece',
            'conversion_factor' => 1,
            'selling_price' => 1000,
            'is_base_unit' => true,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
            'is_active' => true,
        ]);

        $this->sale = Sale::create([
            'sale_number' => 'SALE-TEST-001',
            'sold_at' => now(),
            'subtotal' => 5000,
            'discount' => 0,
            'total_amount' => 5000,
            'status' => 'completed',
        ]);
    }

    private function createBatch(
        float $quantity,
        float $unitCost,
        string $receivedDate,
        ?string $expiryDate = null
    ): StockBatch {
        return StockBatch::create([
            'product_id' => $this->product->id,
            'batch_number' => 'BATCH-' . uniqid(),
            'received_date' => $receivedDate,
            'expiry_date' => $expiryDate,
            'initial_quantity' => $quantity,
            'remaining_quantity' => $quantity,
            'unit_cost' => $unitCost,
        ]);
    }

    private function createSaleItem(float $baseQuantity): SaleItem
    {
        return SaleItem::create([
            'sale_id' => $this->sale->id,
            'product_id' => $this->product->id,
            'product_unit_id' => $this->unit->id,
            'quantity' => $baseQuantity,
            'conversion_factor' => 1,
            'base_quantity' => $baseQuantity,
            'unit_selling_price' => 1000,
            'total_price' => $baseQuantity * 1000,
        ]);
    }

    public function test_non_expiry_products_are_allocated_using_fifo(): void
    {
        $olderBatch = $this->createBatch(
            5,
            600,
            '2026-12-01'
        );

        $newerBatch = $this->createBatch(
            5,
            800,
            '2026-12-05'
        );

        $saleItem = $this->createSaleItem(7);

        $service = new StockAllocationService();

        $totalCost = DB::transaction(
            fn () => $service->allocate($saleItem)
        );

        $this->assertEquals(0, (float) $olderBatch->fresh()->remaining_quantity);
        $this->assertEquals(3, (float) $newerBatch->fresh()->remaining_quantity);

        $this->assertEquals(4600, $totalCost);

        $this->assertDatabaseHas('sale_item_batch_allocations', [
            'sale_item_id' => $saleItem->id,
            'stock_batch_id' => $olderBatch->id,
            'quantity' => 5,
        ]);

        $this->assertDatabaseHas('sale_item_batch_allocations', [
            'sale_item_id' => $saleItem->id,
            'stock_batch_id' => $newerBatch->id,
            'quantity' => 2,
        ]);
    }

    public function test_expiry_tracked_products_are_allocated_using_fefo(): void
    {
        $this->product->update([
            'track_expiry' => true,
        ]);

        $laterExpiryBatch = $this->createBatch(
            5,
            800,
            '2026-12-01',
            '2027-06-30'
        );

        $earlierExpiryBatch = $this->createBatch(
            5,
            600,
            '2026-12-05',
            '2027-03-30'
        );

        $saleItem = $this->createSaleItem(3);

        $service = new StockAllocationService();

        $totalCost = DB::transaction(
            fn () => $service->allocate($saleItem)
        );

        $this->assertEquals(
            2,
            (float) $earlierExpiryBatch->fresh()->remaining_quantity
        );

        $this->assertEquals(
            5,
            (float) $laterExpiryBatch->fresh()->remaining_quantity
        );

        $this->assertEquals(1800, $totalCost);

        $this->assertDatabaseHas('sale_item_batch_allocations', [
            'sale_item_id' => $saleItem->id,
            'stock_batch_id' => $earlierExpiryBatch->id,
            'quantity' => 3,
        ]);
    }

    public function test_expired_stock_is_not_allocated(): void
    {
        $this->product->update([
            'track_expiry' => true,
        ]);

        $expiredBatch = $this->createBatch(
            10,
            500,
            '2026-10-01',
            now()->subDay()->toDateString()
        );

        $validBatch = $this->createBatch(
            5,
            700,
            '2026-12-01',
            now()->addDays(30)->toDateString()
        );

        $saleItem = $this->createSaleItem(3);

        $service = new StockAllocationService();

        DB::transaction(
            fn () => $service->allocate($saleItem)
        );

        $this->assertEquals(
            10,
            (float) $expiredBatch->fresh()->remaining_quantity
        );

        $this->assertEquals(
            2,
            (float) $validBatch->fresh()->remaining_quantity
        );

        $this->assertDatabaseMissing('sale_item_batch_allocations', [
            'sale_item_id' => $saleItem->id,
            'stock_batch_id' => $expiredBatch->id,
        ]);
    }

    public function test_sale_is_rejected_when_stock_is_insufficient(): void
    {
        $batch = $this->createBatch(
            3,
            600,
            '2026-12-01'
        );

        $saleItem = $this->createSaleItem(5);

        $service = new StockAllocationService();

        try {
            DB::transaction(
                fn () => $service->allocate($saleItem)
            );

            $this->fail('Expected insufficient stock validation exception.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }

        $this->assertEquals(
            3,
            (float) $batch->fresh()->remaining_quantity
        );

        $this->assertDatabaseMissing('sale_item_batch_allocations', [
            'sale_item_id' => $saleItem->id,
        ]);

        $this->assertDatabaseMissing('stock_movements', [
            'reference_type' => 'sale',
            'reference_id' => $saleItem->sale_id,
        ]);
    }

    public function test_successful_allocation_creates_correct_stock_movement(): void
    {
        $batch = $this->createBatch(
            10,
            750,
            '2026-12-01'
        );

        $saleItem = $this->createSaleItem(4);

        $service = new StockAllocationService();

        DB::transaction(
            fn () => $service->allocate($saleItem)
        );

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'stock_batch_id' => $batch->id,
            'movement_type' => 'sale',
            'quantity' => -4,
            'unit_cost' => 750,
            'reference_type' => 'sale',
            'reference_id' => $saleItem->sale_id,
        ]);

        $this->assertEquals(
            6,
            (float) $batch->fresh()->remaining_quantity
        );
    }

    public function test_depleted_batches_are_skipped_during_allocation(): void
    {
        $depletedBatch = $this->createBatch(
            5,
            500,
            '2026-12-01'
        );

        $depletedBatch->update([
            'remaining_quantity' => 0,
        ]);

        $availableBatch = $this->createBatch(
            5,
            700,
            '2026-12-05'
        );

        $saleItem = $this->createSaleItem(3);

        $service = new StockAllocationService();

        DB::transaction(
            fn () => $service->allocate($saleItem)
        );

        $this->assertEquals(
            0,
            (float) $depletedBatch->fresh()->remaining_quantity
        );

        $this->assertEquals(
            2,
            (float) $availableBatch->fresh()->remaining_quantity
        );

        $this->assertDatabaseMissing('sale_item_batch_allocations', [
            'sale_item_id' => $saleItem->id,
            'stock_batch_id' => $depletedBatch->id,
        ]);

        $this->assertDatabaseHas('sale_item_batch_allocations', [
            'sale_item_id' => $saleItem->id,
            'stock_batch_id' => $availableBatch->id,
            'quantity' => 3,
        ]);
    }

    public function test_sale_item_cannot_be_allocated_twice(): void
    {
        $batch = $this->createBatch(
            10,
            600,
            '2026-12-01'
        );

        $saleItem = $this->createSaleItem(3);

        $service = new StockAllocationService();

        DB::transaction(
            fn () => $service->allocate($saleItem)
        );

        $this->expectException(\LogicException::class);

        DB::transaction(
            fn () => $service->allocate($saleItem)
        );
    }

    public function test_inactive_products_cannot_be_allocated(): void
    {
        $this->product->update([
            'is_active' => false,
        ]);

        $batch = $this->createBatch(
            10,
            600,
            '2026-12-01'
        );

        $saleItem = $this->createSaleItem(2);

        $service = new StockAllocationService();

        try {
            DB::transaction(
                fn () => $service->allocate($saleItem)
            );

            $this->fail('Expected inactive product validation exception.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }

        $this->assertEquals(
            10,
            (float) $batch->fresh()->remaining_quantity
        );

        $this->assertDatabaseMissing('sale_item_batch_allocations', [
            'sale_item_id' => $saleItem->id,
        ]);
    }
}