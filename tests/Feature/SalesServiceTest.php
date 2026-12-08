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

        $this->salesService = new SalesService();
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
}