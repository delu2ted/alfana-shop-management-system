<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function createProductWithUnit(
        string $productName,
        string $unitName
    ): array {
        $category = Category::create([
            'name' => 'Test Category' . uniqid(),
            'description' => 'Testing category',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => $productName,
            'description' => 'Test product',
            'track_expiry' => false,
            'low_stock_threshold' => 5,
            'current_selling_price' => 1000,
            'is_active' => true,
        ]);

        $unit = ProductUnit::create([
            'product_id' => $product->id,
            'unit_name' => $unitName,
            'conversion_factor' => 1,
            'selling_price' => 1000,
            'is_base_unit' => true,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
            'is_active' => true,
        ]);

        return [$product, $unit];
    }

    private function createPriceHistory(
        Product $product,
        ProductUnit $unit,
        string $date,
        string $reason = 'Test price change'
    ): PriceHistory {
        return PriceHistory::create([
            'product_id' => $product->id,
            'product_unit_id' => $unit->id,
            'old_selling_price' => 1000,
            'new_selling_price' => 1200,
            'effective_date' => $date,
            'reason' => $reason,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('price-histories.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_price_history(): void
    {
        $this->actingAs(User::factory()->create());

        [$product, $unit] = $this->createProductWithUnit(
            'Test Sugar',
            'Packet'
        );

        $history = $this->createPriceHistory(
            $product,
            $unit,
            now()->toDateString()
        );

        $response = $this->get(route('price-histories.index'));

        $response->assertOk();

        $response->assertViewHas('priceHistories', function ($histories) use ($history) {
            return $histories->getCollection()->contains('id', $history->id);
        });
    }

    public function test_price_history_can_be_searched_by_product_unit_and_reason(): void
    {
        $this->actingAs(User::factory()->create());

        [$product, $unit] = $this->createProductWithUnit(
            'Special Cooking Oil',
            'Bottle'
        );

        $history = $this->createPriceHistory(
            $product,
            $unit,
            now()->toDateString(),
            'Supplier price increase'
        );

        // Search by product name.
        $response = $this->get(route('price-histories.index', [
            'search' => 'Special Cooking Oil',
        ]));

        $response->assertOk();
        $response->assertViewHas('priceHistories', function ($histories) use ($history) {
            return $histories->getCollection()->contains('id', $history->id);
        });

        // Search by unit name.
        $response = $this->get(route('price-histories.index', [
            'search' => 'Bottle',
        ]));

        $response->assertOk();
        $response->assertViewHas('priceHistories', function ($histories) use ($history) {
            return $histories->getCollection()->contains('id', $history->id);
        });

        // Search by reason.
        $response = $this->get(route('price-histories.index', [
            'search' => 'Supplier price increase',
        ]));

        $response->assertOk();
        $response->assertViewHas('priceHistories', function ($histories) use ($history) {
            return $histories->getCollection()->contains('id', $history->id);
        });
    }

    public function test_price_history_can_be_filtered_by_product_unit_and_date_range(): void
    {
        $this->actingAs(User::factory()->create());

        [$product, $unit] = $this->createProductWithUnit(
            'Filtered Product',
            'Piece'
        );

        [$anotherProduct, $anotherUnit] = $this->createProductWithUnit(
            'Another Product',
            'Box'
        );

        $matchingHistory = $this->createPriceHistory(
            $product,
            $unit,
            '2026-12-03',
            'Matching record'
        );

        $this->createPriceHistory(
            $product,
            $unit,
            '2026-11-15',
            'Older record'
        );

        $this->createPriceHistory(
            $anotherProduct,
            $anotherUnit,
            '2026-12-04',
            'Different product'
        );

        $response = $this->get(route('price-histories.index', [
            'product_id' => $product->id,
            'product_unit_id' => $unit->id,
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
        ]));

        $response->assertOk();

        $response->assertViewHas('priceHistories', function ($histories) use ($matchingHistory) {
            $records = $histories->getCollection();

            return $records->count() === 1
                && $records->contains('id', $matchingHistory->id);
        });
    }
}