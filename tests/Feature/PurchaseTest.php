<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Purchase;
use App\Models\PurchaseAttachment;
use App\Models\PurchaseItem;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Illuminate\Support\Str;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->actingAs($this->user);

        Storage::fake('local');
    }

    /**
     * Create a product with a base unit and purchase unit.
     */
    private function createProduct(
        string $name = 'Test Product',
        bool $trackExpiry = false,
        float $conversionFactor = 1
    ): array {
        $category = Category::create([
            'name' => 'Test Category'.Str::uuid(),
            'description' => 'Category for purchase tests',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'description' => 'Test product',
            'track_expiry' => $trackExpiry,
            'low_stock_threshold' => 2,
            'current_selling_price' => 1000,
            'is_active' => true,
        ]);

        $baseUnit = ProductUnit::create([
            'product_id' => $product->id,
            'unit_name' => 'Piece',
            'conversion_factor' => 1,
            'is_base_unit' => true,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
            'selling_price' => 1000,
            'is_active' => true,
        ]);

        if ($conversionFactor == 1) {
            return [$product, $baseUnit];
        }

        $purchaseUnit = ProductUnit::create([
            'product_id' => $product->id,
            'unit_name' => 'Box',
            'conversion_factor' => $conversionFactor,
            'is_base_unit' => false,
            'is_purchase_unit' => true,
            'is_sale_unit' => false,
            'selling_price' => null,
            'is_active' => true,
        ]);

        return [$product, $purchaseUnit];
    }

    /**
     * Standard valid purchase data.
     */
    private function purchaseData(
        Product $product,
        ProductUnit $unit,
        array $overrides = []
    ): array {
        return array_replace_recursive([
            'purchase_date' => now()->toDateString(),
            'wholesaler_name' => 'Test Wholesaler',
            'receipt_number' => 'RCPT-001',
            'receipt_amount' => 10000,
            'actual_amount_paid' => 10000,
            'payment_method' => 'cash',
            'notes' => 'Purchase test',
            'items' => [
                [
                    'product_id' => $product->id,
                    'product_unit_id' => $unit->id,
                    'quantity' => 10,
                    'unit_cost' => 1000,
                    'batch_number' => 'BATCH-001',
                    'expiry_date' => null,
                ],
            ],
        ], $overrides);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        auth()->logout();

        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_purchase_pages_require_authentication(): void
    {
        auth()->logout();

        $this->get(route('purchases.index'))
            ->assertRedirect(route('login'));

        $this->get(route('purchases.create'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_purchase_pages(): void
    {
        $this->get(route('purchases.index'))
            ->assertOk();

        $this->get(route('purchases.create'))
            ->assertOk();
    }

    public function test_user_can_record_purchase_and_update_inventory(): void
    {
        [$product, $unit] = $this->createProduct();

        $data = $this->purchaseData($product, $unit);

        $response = $this->post(route('purchases.store'), $data);

        $purchase = Purchase::first();

        $this->assertNotNull($purchase);

        $response->assertRedirect(
            route('purchases.show', $purchase)
        );

        $this->assertDatabaseHas('purchases', [
            'id' => $purchase->id,
            'wholesaler_name' => 'Test Wholesaler',
            'total_amount' => 10000,
            'actual_amount_paid' => 10000,
            'payment_method' => 'cash',
        ]);

        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'base_quantity' => 10,
            'total_cost' => 10000,
        ]);

        $this->assertDatabaseHas('stock_batches', [
            'product_id' => $product->id,
            'initial_quantity' => 10,
            'remaining_quantity' => 10,
            'unit_cost' => 1000,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'movement_type' => 'purchase',
            'quantity' => 10,
            'reference_type' => 'purchase',
            'reference_id' => $purchase->id,
        ]);
    }

    public function test_purchase_unit_conversion_updates_base_stock_correctly(): void
    {
        [$product, $purchaseUnit] = $this->createProduct(
            'Bottled Water',
            false,
            50
        );

        $data = $this->purchaseData($product, $purchaseUnit, [
            'items' => [
                [
                    'product_id' => $product->id,
                    'product_unit_id' => $purchaseUnit->id,
                    'quantity' => 2,
                    'unit_cost' => 15000,
                    'batch_number' => 'BOX-001',
                    'expiry_date' => null,
                ],
            ],
        ]);

        $this->post(route('purchases.store'), $data)
            ->assertRedirect();

        $purchaseItem = PurchaseItem::first();

        $this->assertSame(100.0, (float) $purchaseItem->base_quantity);

        $this->assertSame(30000.0, (float) $purchaseItem->total_cost);

        $this->assertDatabaseHas('stock_batches', [
            'product_id' => $product->id,
            'initial_quantity' => 100,
            'remaining_quantity' => 100,
            'unit_cost' => 300,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'movement_type' => 'purchase',
            'quantity' => 100,
            'unit_cost' => 300,
        ]);
    }

    public function test_purchase_can_contain_multiple_products(): void
    {
        [$firstProduct, $firstUnit] = $this->createProduct('Product One');

        [$secondProduct, $secondUnit] = $this->createProduct('Product Two');

        $data = $this->purchaseData($firstProduct, $firstUnit, [
            'items' => [
                [
                    'product_id' => $firstProduct->id,
                    'product_unit_id' => $firstUnit->id,
                    'quantity' => 5,
                    'unit_cost' => 1000,
                ],
                [
                    'product_id' => $secondProduct->id,
                    'product_unit_id' => $secondUnit->id,
                    'quantity' => 3,
                    'unit_cost' => 2000,
                ],
            ],
        ]);

        $this->post(route('purchases.store'), $data)
            ->assertRedirect();

        $purchase = Purchase::first();

        $this->assertSame(11000.0, (float) $purchase->total_amount);

        $this->assertSame(2, $purchase->items()->count());

        $this->assertSame(2, StockBatch::count());

        $this->assertSame(2, StockMovement::count());
    }

    public function test_multiple_receipt_files_can_be_uploaded(): void
    {
        [$product, $unit] = $this->createProduct();

        $data = $this->purchaseData($product, $unit);

        $data['receipt_files'] = [
            UploadedFile::fake()->image('receipt-one.jpg'),
            UploadedFile::fake()->image('receipt-two.jpg'),
        ];

        $this->post(route('purchases.store'), $data)
            ->assertRedirect();

        $this->assertSame(2, PurchaseAttachment::count());

        foreach (PurchaseAttachment::all() as $attachment) {
            Storage::disk('local')->assertExists(
                $attachment->file_path
            );
        }
    }

    public function test_purchase_rejects_unit_belonging_to_another_product(): void
    {
        [$firstProduct, $firstUnit] = $this->createProduct('Product One');

        [$secondProduct, $secondUnit] = $this->createProduct('Product Two');

        $data = $this->purchaseData($firstProduct, $firstUnit, [
            'items' => [
                [
                    'product_id' => $firstProduct->id,
                    'product_unit_id' => $secondUnit->id,
                    'quantity' => 5,
                    'unit_cost' => 1000,
                ],
            ],
        ]);

        $response = $this->from(route('purchases.create'))
            ->post(route('purchases.store'), $data);

        $response->assertSessionHasErrors('items.0.product_unit_id');

        $this->assertSame(0, Purchase::count());

        $this->assertSame(0, StockBatch::count());
    }

    public function test_inactive_product_cannot_be_purchased(): void
    {
        [$product, $unit] = $this->createProduct();

        $product->update([
            'is_active' => false,
        ]);

        $data = $this->purchaseData($product, $unit);

        $response = $this->from(route('purchases.create'))
            ->post(route('purchases.store'), $data);

        $response->assertSessionHasErrors('items.0.product_id');

        $this->assertSame(0, Purchase::count());
    }

    public function test_expiry_date_is_required_for_expiry_tracked_products(): void
    {
        [$product, $unit] = $this->createProduct(
            'Expiry Tracked Product',
            true
        );

        $data = $this->purchaseData($product, $unit);

        $response = $this->from(route('purchases.create'))
            ->post(route('purchases.store'), $data);

        $response->assertSessionHasErrors('items.0.expiry_date');

        $this->assertSame(0, Purchase::count());
    }

    public function test_expiry_date_is_saved_for_expiry_tracked_products(): void
    {
        [$product, $unit] = $this->createProduct(
            'Expiry Tracked Product',
            true
        );

        $expiryDate = now()->addMonths(6)->toDateString();

        $data = $this->purchaseData($product, $unit, [
            'items' => [
                [
                    'product_id' => $product->id,
                    'product_unit_id' => $unit->id,
                    'quantity' => 5,
                    'unit_cost' => 1000,
                    'expiry_date' => $expiryDate,
                ],
            ],
        ]);

        $this->post(route('purchases.store'), $data)
            ->assertRedirect();

        $this->assertDatabaseHas('stock_batches', [
            'product_id' => $product->id,
            'expiry_date' => $expiryDate . ' 00:00:00',
        ]);
    }

    public function test_invalid_payment_method_is_rejected(): void
    {
        [$product, $unit] = $this->createProduct();

        $data = $this->purchaseData($product, $unit, [
            'payment_method' => 'bank',
        ]);

        $response = $this->from(route('purchases.create'))
            ->post(route('purchases.store'), $data);

        $response->assertSessionHasErrors('payment_method');

        $this->assertSame(0, Purchase::count());
    }

    public function test_purchase_details_page_can_be_viewed(): void
    {
        [$product, $unit] = $this->createProduct();

        $data = $this->purchaseData($product, $unit);

        $this->post(route('purchases.store'), $data);

        $purchase = Purchase::firstOrFail();

        $this->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertSee($purchase->purchase_number)
            ->assertSee($product->name);
    }
}