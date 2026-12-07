<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\PriceHistory;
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
            'current_selling_price' => 500,
        ]);

        $product = \App\Models\Product::where('name', 'Mineral Water')
            ->firstOrFail();

        $this->assertMatchesRegularExpression(
            '/^ALF-\d{4,}$/',
            $product->sku
        );

        $product = Product::where('name', 'Mineral Water')->firstOrFail();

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

    public function test_updating_unit_price_creates_price_history(): void
    {
        $user = User::factory()->create();

        $product = Product::create([
            'name' => 'Sugar',
            'current_selling_price' => 1500,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $unit = $product->units()->create([
            'unit_name' => 'Kilogram',
            'conversion_factor' => 1,
            'selling_price' => 1500,
            'is_base_unit' => true,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put(route('products.update', $product), [
                'name' => 'Sugar',
                'low_stock_threshold' => 5,
                'units' => [
                    [
                        'id' => $unit->id,
                        'unit_name' => 'Kilogram',
                        'conversion_factor' => 1,
                        'selling_price' => 1700,
                        'is_base_unit' => 1,
                        'is_purchase_unit' => 1,
                        'is_sale_unit' => 1,
                    ],
                ],
            ])
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('price_histories', [
            'product_id' => $product->id,
            'product_unit_id' => $unit->id,
            'old_selling_price' => 1500,
            'new_selling_price' => 1700,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'current_selling_price' => 1700,
        ]);
    }

    public function test_updating_multiple_unit_prices_creates_separate_history_records(): void
    {
        $user = User::factory()->create();

        $product = Product::create([
            'name' => 'Rice',
            'current_selling_price' => 2000,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $piece = $product->units()->create([
            'unit_name' => 'Kilogram',
            'conversion_factor' => 1,
            'selling_price' => 2000,
            'is_base_unit' => true,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
            'is_active' => true,
        ]);

        $bag = $product->units()->create([
            'unit_name' => 'Bag',
            'conversion_factor' => 25,
            'selling_price' => 45000,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put(route('products.update', $product), [
                'name' => 'Rice',
                'low_stock_threshold' => 5,
                'units' => [
                    [
                        'id' => $piece->id,
                        'unit_name' => 'Kilogram',
                        'conversion_factor' => 1,
                        'selling_price' => 2200,
                        'is_base_unit' => 1,
                        'is_purchase_unit' => 1,
                        'is_sale_unit' => 1,
                    ],
                    [
                        'id' => $bag->id,
                        'unit_name' => 'Bag',
                        'conversion_factor' => 25,
                        'selling_price' => 48000,
                        'is_purchase_unit' => 1,
                        'is_sale_unit' => 1,
                    ],
                ],
            ])
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('price_histories', [
            'product_unit_id' => $piece->id,
            'old_selling_price' => 2000,
            'new_selling_price' => 2200,
        ]);

        $this->assertDatabaseHas('price_histories', [
            'product_unit_id' => $bag->id,
            'old_selling_price' => 45000,
            'new_selling_price' => 48000,
        ]);

        $this->assertEquals(
            2,
            PriceHistory::where('product_id', $product->id)->count()
        );
    }

    public function test_unchanged_unit_price_does_not_create_duplicate_history(): void
    {
        $user = User::factory()->create();

        $product = Product::create([
            'name' => 'Milk',
            'current_selling_price' => 1000,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $unit = $product->units()->create([
            'unit_name' => 'Bottle',
            'conversion_factor' => 1,
            'selling_price' => 1000,
            'is_base_unit' => true,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put(route('products.update', $product), [
                'name' => 'Milk',
                'low_stock_threshold' => 5,
                'units' => [
                    [
                        'id' => $unit->id,
                        'unit_name' => 'Bottle',
                        'conversion_factor' => 1,
                        'selling_price' => 1000,
                        'is_base_unit' => 1,
                        'is_purchase_unit' => 1,
                        'is_sale_unit' => 1,
                    ],
                ],
            ])
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseMissing('price_histories', [
            'product_id' => $product->id,
            'product_unit_id' => $unit->id,
        ]);
    }

    public function test_new_unit_with_selling_price_records_initial_price_history(): void
    {
        $user = User::factory()->create();

        $product = Product::create([
            'name' => 'Cooking Oil',
            'current_selling_price' => 5000,
            'low_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $baseUnit = $product->units()->create([
            'unit_name' => 'Litre',
            'conversion_factor' => 1,
            'selling_price' => 5000,
            'is_base_unit' => true,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put(route('products.update', $product), [
                'name' => 'Cooking Oil',
                'low_stock_threshold' => 5,
                'units' => [
                    [
                        'id' => $baseUnit->id,
                        'unit_name' => 'Litre',
                        'conversion_factor' => 1,
                        'selling_price' => 5000,
                        'is_base_unit' => 1,
                        'is_purchase_unit' => 1,
                        'is_sale_unit' => 1,
                    ],
                    [
                        'unit_name' => 'Jerrycan',
                        'conversion_factor' => 5,
                        'selling_price' => 23000,
                        'is_purchase_unit' => 1,
                        'is_sale_unit' => 1,
                    ],
                ],
            ])
            ->assertRedirect(route('products.index'));

        $newUnit = ProductUnit::where('product_id', $product->id)
            ->where('unit_name', 'Jerrycan')
            ->firstOrFail();

        $this->assertDatabaseHas('price_histories', [
            'product_id' => $product->id,
            'product_unit_id' => $newUnit->id,
            'old_selling_price' => null,
            'new_selling_price' => 23000,
        ]);
    }

    public function test_product_cannot_be_created_without_a_purchase_unit(): void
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
                    'is_base_unit' => 1,
                    'is_sale_unit' => 1,
                ],
            ],
        ])
        ->assertSessionHasErrors('units');
}

public function test_product_cannot_be_created_without_a_selling_unit(): void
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
                    'is_base_unit' => 1,
                    'is_purchase_unit' => 1,
                ],
            ],
        ])
        ->assertSessionHasErrors('units');
}

public function test_product_cannot_be_updated_without_a_purchase_unit(): void
{
    $user = User::factory()->create();

    $product = Product::create([
        'name' => 'Test Product',
        'current_selling_price' => 100,
        'low_stock_threshold' => 5,
        'is_active' => true,
    ]);

    $unit = $product->units()->create([
        'unit_name' => 'Piece',
        'conversion_factor' => 1,
        'selling_price' => 100,
        'is_base_unit' => true,
        'is_purchase_unit' => true,
        'is_sale_unit' => true,
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->put(route('products.update', $product), [
            'name' => 'Test Product',
            'low_stock_threshold' => 5,
            'units' => [
                [
                    'id' => $unit->id,
                    'unit_name' => 'Piece',
                    'conversion_factor' => 1,
                    'selling_price' => 100,
                    'is_base_unit' => 1,
                    'is_sale_unit' => 1,
                ],
            ],
        ])
        ->assertSessionHasErrors('units');
}

public function test_product_cannot_be_updated_without_a_selling_unit(): void
{
    $user = User::factory()->create();

    $product = Product::create([
        'name' => 'Test Product',
        'current_selling_price' => 100,
        'low_stock_threshold' => 5,
        'is_active' => true,
    ]);

    $unit = $product->units()->create([
        'unit_name' => 'Piece',
        'conversion_factor' => 1,
        'selling_price' => 100,
        'is_base_unit' => true,
        'is_purchase_unit' => true,
        'is_sale_unit' => true,
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->put(route('products.update', $product), [
            'name' => 'Test Product',
            'low_stock_threshold' => 5,
            'units' => [
                [
                    'id' => $unit->id,
                    'unit_name' => 'Piece',
                    'conversion_factor' => 1,
                    'selling_price' => 100,
                    'is_base_unit' => 1,
                    'is_purchase_unit' => 1,
                ],
            ],
        ])
        ->assertSessionHasErrors('units');
}

}
