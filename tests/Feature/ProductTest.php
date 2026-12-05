<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_products(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('products.index'))
            ->assertOk();
    }

    public function test_authenticated_user_can_view_product_creation_form(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('products.create'))
            ->assertOk();
    }

    public function test_authenticated_user_can_create_product_with_units(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'name' => 'Beverages',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('products.store'), [
                'category_id' => $category->id,
                'name' => 'Mineral Water',
                'sku' => 'WAT001',
                'barcode' => '123456789',
                'low_stock_threshold' => 10,
                'units' => [
                    [
                        'unit_name' => 'Piece',
                        'conversion_factor' => 1,
                        'selling_price' => 500,
                        'is_base_unit' => 1,
                        'is_purchase_unit' => 1,
                        'is_sale_unit' => 1,
                    ],
                    [
                        'unit_name' => 'Crate',
                        'conversion_factor' => 12,
                        'selling_price' => 5500,
                        'is_purchase_unit' => 1,
                    ],
                ],
            ])
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Mineral Water',
            'sku' => 'WAT001',
            'current_selling_price' => 500,
        ]);

        $product = Product::where('sku', 'WAT001')->firstOrFail();

        $this->assertDatabaseHas('product_units', [
            'product_id' => $product->id,
            'unit_name' => 'Piece',
            'conversion_factor' => 1,
            'is_base_unit' => true,
        ]);

        $this->assertDatabaseHas('product_units', [
            'product_id' => $product->id,
            'unit_name' => 'Crate',
            'conversion_factor' => 12,
        ]);
    }

    public function test_product_requires_exactly_one_base_unit(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('products.store'), [
                'name' => 'Test Product',
                'low_stock_threshold' => 5,
                'units' => [
                    [
                        'unit_name' => 'Piece',
                        'conversion_factor' => 1,
                        'selling_price' => 100,
                    ],
                ],
            ])
            ->assertSessionHasErrors('units');
    }

    public function test_product_can_be_deactivated(): void
    {
        $user = User::factory()->create();

        $product = Product::create([
            'name' => 'Old Product',
            'current_selling_price' => 100,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'is_active' => false,
        ]);
    }

    public function test_product_edit_page_can_be_viewed(): void
    {
        $user = User::factory()->create();

        $product = Product::create([
            'name' => 'Test Product',
            'current_selling_price' => 100,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('products.edit', $product))
            ->assertOk();
    }
}