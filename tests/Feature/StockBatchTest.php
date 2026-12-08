\<?php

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
&#x20;   use RefreshDatabase;

&#x20;   protected User $user;

&#x20;   protected Category $category;

&#x20;   protected function setUp(): void
&#x20;   {
&#x20;       parent::setUp();

&#x20;       $this->user = User::factory()->create();

&#x20;       $this->actingAs($this->user);

&#x20;       $this->category = Category::create([
&#x20;           'name' => 'Test Category ' . Str::uuid(),
&#x20;           'description' => 'Stock batch test category',
&#x20;           'is_active' => true,
&#x20;       ]);
&#x20;   }

&#x20;   private function createProduct(string $name = 'Test Product'): Product
&#x20;   {
&#x20;       return Product::create([
&#x20;           'category_id' => $this->category->id,
&#x20;           'name' => $name,
&#x20;           'description' => 'Product for stock batch tests',
&#x20;           'track_expiry' => true,
&#x20;           'low_stock_threshold' => 5,
&#x20;           'current_selling_price' => 1000,
&#x20;           'is_active' => true,
&#x20;       ]);
&#x20;   }

&#x20;   private function createBatch(
&#x20;       Product $product,
&#x20;       array $overrides = []
&#x20;   ): StockBatch {
&#x20;       return StockBatch::create(array_merge([
&#x20;           'product_id' => $product->id,
&#x20;           'batch_number' => 'BATCH-' . Str::upper(Str::random(6)),
&#x20;           'received_date' => now()->toDateString(),
&#x20;           'expiry_date' => now()->addMonths(6)->toDateString(),
&#x20;           'initial_quantity' => 20,
&#x20;           'remaining_quantity' => 20,
&#x20;           'unit_cost' => 500,
&#x20;       ], $overrides));
&#x20;   }

&#x20;   public function test_guest_cannot_view_stock_batches(): void
&#x20;   {
&#x20;       auth()->logout();

&#x20;       $this->get(route('inventory.batches'))
&#x20;           ->assertRedirect(route('login'));
&#x20;   }

&#x20;   public function test_authenticated_user_can_view_stock_batches(): void
&#x20;   {
&#x20;       $product = $this->createProduct('Chinchin 100g');

&#x20;       $this->createBatch($product);

&#x20;       $this->get(route('inventory.batches'))
&#x20;           ->assertOk()
&#x20;           ->assertSee('Stock Batches')
&#x20;           ->assertSee('Chinchin 100g');
&#x20;   }

&#x20;   public function test_stock_batches_can_be_searched_by_product_name(): void
&#x20;   {
&#x20;       $productOne = $this->createProduct('Chinchin 100g');
&#x20;       $productTwo = $this->createProduct('Biscuits');

&#x20;       $this->createBatch($productOne);
&#x20;       $this->createBatch($productTwo);

&#x20;       $this->get(route('inventory.batches', [
&#x20;           'search' => 'Chinchin',
&#x20;       ]))
&#x20;           ->assertOk()
&#x20;           ->assertSee('Chinchin 100g')
&#x20;           ->assertDontSee('Biscuits');
&#x20;   }

&#x20;   public function test_stock_batches_can_be_filtered_by_product(): void
&#x20;   {
&#x20;       $productOne = $this->createProduct('Chinchin 100g');
&#x20;       $productTwo = $this->createProduct('Biscuits');

&#x20;       $this->createBatch($productOne);
&#x20;       $this->createBatch($productTwo);

&#x20;       $this->get(route('inventory.batches', [
&#x20;           'product_id' => $productOne->id,
&#x20;       ]))
&#x20;           ->assertOk()
&#x20;           ->assertSee('Chinchin 100g')
&#x20;           ->assertDontSee('Biscuits');
&#x20;   }

&#x20;   public function test_stock_batches_can_be_filtered_by_category(): void
&#x20;   {
&#x20;       $product = $this->createProduct('Chinchin 100g');

&#x20;       $otherCategory = Category::create([
&#x20;           'name' => 'Other Category ' . Str::uuid(),
&#x20;           'is_active' => true,
&#x20;       ]);

&#x20;       $otherProduct = Product::create([
&#x20;           'category_id' => $otherCategory->id,
&#x20;           'name' => 'Biscuits',
&#x20;           'track_expiry' => true,
&#x20;           'low_stock_threshold' => 5,
&#x20;           'current_selling_price' => 1000,
&#x20;           'is_active' => true,
&#x20;       ]);

&#x20;       $this->createBatch($product);
&#x20;       $this->createBatch($otherProduct);

&#x20;       $this->get(route('inventory.batches', [
&#x20;           'category_id' => $this->category->id,
&#x20;       ]))
&#x20;           ->assertOk()
&#x20;           ->assertSee('Chinchin 100g')
&#x20;           ->assertDontSee('Biscuits');
&#x20;   }

&#x20;   public function test_expired_batches_can_be_filtered(): void
&#x20;   {
&#x20;       $product = $this->createProduct();

&#x20;       $this->createBatch($product, [
&#x20;           'batch_number' => 'EXPIRED-BATCH',
&#x20;           'expiry_date' => now()->subDay()->toDateString(),
&#x20;       ]);

&#x20;       $this->createBatch($product, [
&#x20;           'batch_number' => 'VALID-BATCH',
&#x20;           'expiry_date' => now()->addMonths(3)->toDateString(),
&#x20;       ]);

&#x20;       $this->get(route('inventory.batches', [
&#x20;           'status' => 'expired',
&#x20;       ]))
&#x20;           ->assertOk()
&#x20;           ->assertSee('EXPIRED-BATCH')
&#x20;           ->assertDontSee('VALID-BATCH');
&#x20;   }

&#x20;   public function test_depleted_batches_can_be_filtered(): void
&#x20;   {
&#x20;       $product = $this->createProduct();

&#x20;       $this->createBatch($product, [
&#x20;           'batch_number' => 'DEPLETED-BATCH',
&#x20;           'remaining_quantity' => 0,
&#x20;       ]);

&#x20;       $this->createBatch($product, [
&#x20;           'batch_number' => 'AVAILABLE-BATCH',
&#x20;           'remaining_quantity' => 10,
&#x20;       ]);

&#x20;       $this->get(route('inventory.batches', [
&#x20;           'status' => 'depleted',
&#x20;       ]))
&#x20;           ->assertOk()
&#x20;           ->assertSee('DEPLETED-BATCH')
&#x20;           ->assertDontSee('AVAILABLE-BATCH');
&#x20;   }

&#x20;   public function test_user_can_view_stock_batch_details(): void
&#x20;   {
&#x20;       $product = $this->createProduct('Chinchin 150g');

&#x20;       $batch = $this->createBatch($product, [
&#x20;           'batch_number' => 'DETAIL-BATCH',
&#x20;           'initial_quantity' => 30,
&#x20;           'remaining_quantity' => 20,
&#x20;           'unit_cost' => 1200,
&#x20;       ]);

&#x20;       $this->get(route('inventory.batches.show', $batch))
&#x20;           ->assertOk()
&#x20;           ->assertSee('Batch Details')
&#x20;           ->assertSee('Chinchin 150g')
&#x20;           ->assertSee('DETAIL-BATCH')
&#x20;           ->assertSee('Initial Quantity')
&#x20;           ->assertSee('Remaining Quantity')
&#x20;           ->assertSee('Stock Movement History')
&#x20;           ->assertSee('Sales Allocations');
&#x20;   }

&#x20;   public function test_guest_cannot_view_stock_batch_details(): void
&#x20;   {
&#x20;       $product = $this->createProduct();

&#x20;       $batch = $this->createBatch($product);

&#x20;       auth()->logout();

&#x20;       $this->get(route('inventory.batches.show', $batch))
&#x20;           ->assertRedirect(route('login'));
&#x20;   }

&#x20;   public function test_stock_batch_listing_supports_pagination(): void
&#x20;   {
&#x20;       $product = $this->createProduct();

&#x20;       for ($i = 1; $i <= 16; $i++) {
&#x20;           $this->createBatch($product, [
&#x20;               'batch_number' => 'BATCH-' . $i,
&#x20;           ]);
&#x20;       }

&#x20;       $this->get(route('inventory.batches'))
&#x20;           ->assertOk()
&#x20;           ->assertSee('BATCH-16')
&#x20;           ->assertDontSee('BATCH-1\</strong>');
&#x20;   }
}
