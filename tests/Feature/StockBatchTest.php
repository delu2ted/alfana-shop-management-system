<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockBatchTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->actingAs($this->user);
    }

    /**
     * Create a category and product for batch tests.
     */
    private function createProduct(
        string $name = 'Test Product'
    ): Product {
        $category = Category::create([
            'name' => 'Category ' . Str::uuid(),
            'description' => 'Stock batch test category',
            'is_active' => true,
        ]);

        return Product::create([
            'category_id' => $category->id,
            'sku' => 'SKU-' . Str::uuid(),
            'name' => $name,
            'description' => 'Product for stock batch tests',
            'track_expiry' => false,
            'low_stock_threshold' => 5,
            'current_selling_price' => 1000,
            'is_active' => true,
        ]);
    }

    /**
     * Create a stock batch.
     */
    private function createBatch(
        Product $product,
        array $overrides = []
    ): StockBatch {
        return StockBatch::create(array_merge([
            'product_id' => $product->id,
            'purchase_item_id' => null,
            'batch_number' => 'BATCH-' . Str::uuid(),
            'received_date' => now()->toDateString(),
            'expiry_date' => null,
            'initial_quantity' => 20,
            'remaining_quantity' => 20,
            'unit_cost' => 500,
        ], $overrides));
    }

    public function test_guest_cannot_access_stock_batches(): void
    {
        auth()->logout();

        $this->get(route('inventory.batches'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_stock_batches(): void
    {
        $product = $this->createProduct();

        $batch = $this->createBatch($product);

        $this->get(route('inventory.batches'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee($batch->batch_number);
    }

    public function test_stock_batches_can_be_searched_by_product_name(): void
    {
        $product = $this->createProduct('Chinchin 100g');

        $batch = $this->createBatch($product);

        $this->get(route('inventory.batches', [
            'search' => 'Chinchin 100g',
        ]))
            ->assertOk()
            ->assertSee($batch->batch_number)
            ->assertSee('Chinchin 100g');
    }

    public function test_stock_batches_can_be_searched_by_batch_number(): void
    {
        $product = $this->createProduct();

        $batch = $this->createBatch($product, [
            'batch_number' => 'SPECIAL-BATCH-001',
        ]);

        $this->get(route('inventory.batches', [
            'search' => 'SPECIAL-BATCH-001',
        ]))
            ->assertOk()
            ->assertSee($batch->batch_number);
    }

    public function test_stock_batches_can_be_filtered_by_product(): void
    {
        $firstProduct = $this->createProduct('Product One');
        $secondProduct = $this->createProduct('Product Two');

        $firstBatch = $this->createBatch($firstProduct);
        $secondBatch = $this->createBatch($secondProduct);

        $this->get(route('inventory.batches', [
            'product_id' => $firstProduct->id,
        ]))
            ->assertOk()
            ->assertSee($firstBatch->batch_number)
            ->assertDontSee($secondBatch->batch_number);
    }

    public function test_stock_batches_can_be_filtered_by_category(): void
    {
        $firstProduct = $this->createProduct('Product One');
        $secondProduct = $this->createProduct('Product Two');

        $firstBatch = $this->createBatch($firstProduct);
        $secondBatch = $this->createBatch($secondProduct);

        $this->get(route('inventory.batches', [
            'category_id' => $firstProduct->category_id,
        ]))
            ->assertOk()
            ->assertSee($firstBatch->batch_number)
            ->assertDontSee($secondBatch->batch_number);
    }

    public function test_expired_batches_can_be_filtered(): void
    {
        $product = $this->createProduct();

        $expiredBatch = $this->createBatch($product, [
            'batch_number' => 'EXPIRED-BATCH',
            'expiry_date' => now()->subDay()->toDateString(),
        ]);

        $availableBatch = $this->createBatch($product, [
            'batch_number' => 'AVAILABLE-BATCH',
        ]);

        $this->get(route('inventory.batches', [
            'status' => 'expired',
        ]))
            ->assertOk()
            ->assertSee($expiredBatch->batch_number)
            ->assertDontSee($availableBatch->batch_number);
    }

    public function test_expiring_batches_can_be_filtered(): void
    {
        $product = $this->createProduct();

        $expiringBatch = $this->createBatch($product, [
            'batch_number' => 'EXPIRING-BATCH',
            'expiry_date' => now()->addDays(10)->toDateString(),
        ]);

        $availableBatch = $this->createBatch($product, [
            'batch_number' => 'AVAILABLE-BATCH',
        ]);

        $this->get(route('inventory.batches', [
            'status' => 'expiring',
        ]))
            ->assertOk()
            ->assertSee($expiringBatch->batch_number)
            ->assertDontSee($availableBatch->batch_number);
    }

    public function test_depleted_batches_can_be_filtered(): void
    {
        $product = $this->createProduct();

        $depletedBatch = $this->createBatch($product, [
            'batch_number' => 'DEPLETED-BATCH',
            'remaining_quantity' => 0,
        ]);

        $availableBatch = $this->createBatch($product, [
            'batch_number' => 'AVAILABLE-BATCH',
        ]);

        $this->get(route('inventory.batches', [
            'status' => 'depleted',
        ]))
            ->assertOk()
            ->assertSee($depletedBatch->batch_number)
            ->assertDontSee($availableBatch->batch_number);
    }

    public function test_user_can_view_batch_details(): void
    {
        $product = $this->createProduct('Chinchin 150g');

        $batch = $this->createBatch($product);

        $this->get(route('inventory.batches.show', $batch))
            ->assertOk()
            ->assertSee('Batch Details')
            ->assertSee($product->name)
            ->assertSee($batch->batch_number);
    }

    public function test_guest_cannot_view_batch_details(): void
    {
        $product = $this->createProduct();

        $batch = $this->createBatch($product);

        auth()->logout();

        $this->get(route('inventory.batches.show', $batch))
            ->assertRedirect(route('login'));
    }

    public function test_stock_batch_listing_is_paginated(): void
    {
        $product = $this->createProduct();

        for ($i = 1; $i <= 16; $i++) {
            $this->createBatch($product, [
                'batch_number' => 'BATCH-' . str_pad($i, 3, '0', STR_PAD_LEFT),
            ]);
        }

        // First page should contain the 15 newest batches.
        $this->get(route('inventory.batches'))
            ->assertOk()
            ->assertSee('BATCH-016')
            ->assertSee('BATCH-002')
            ->assertDontSee('BATCH-001');

        // Second page should contain the remaining batch.
        $this->get(route('inventory.batches', ['page' => 2]))
            ->assertOk()
            ->assertSee('BATCH-001')
            ->assertDontSee('BATCH-016');
    }
}