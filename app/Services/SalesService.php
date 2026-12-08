<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesService
{
    /**
     * Validate sale items and calculate their quantities and prices.
     *
     * Conversion factors and default prices are retrieved from
     * the database rather than trusted from the submitted form.
     */
    public function prepareItems(array $items): array
    {
        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => 'A sale must contain at least one product.',
            ]);
        }

        $preparedItems = [];

        foreach ($items as $index => $item) {
            $productId = $item['product_id'] ?? null;
            $unitId = $item['product_unit_id'] ?? null;
            $quantity = round((float) ($item['quantity'] ?? 0), 3);

            if (!$productId || !$unitId) {
                throw ValidationException::withMessages([
                    "items.{$index}" => 'A product and selling unit are required.',
                ]);
            }

            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => 'Quantity must be greater than zero.',
                ]);
            }

            // Lock the product to protect inventory operations.
            $product = Product::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if (!$product) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => 'The selected product does not exist.',
                ]);
            }

            if (!$product->is_active) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => 'This product is inactive.',
                ]);
            }

            // Retrieve a selling unit belonging to the selected product.
            $unit = ProductUnit::query()
                ->whereKey($unitId)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            if (!$unit) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_unit_id" =>
                        'The selected unit does not belong to this product.',
                ]);
            }

            if (!$unit->is_active || !$unit->is_sale_unit) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_unit_id" =>
                        'This unit is not available for sale.',
                ]);
            }

            $conversionFactor = round(
                (float) $unit->conversion_factor,
                3
            );

            if ($conversionFactor <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_unit_id" =>
                        'The unit has an invalid conversion factor.',
                ]);
            }

            // Use the database selling price as the default.
            $originalPrice = round(
                (float) $unit->selling_price,
                2
            );

            $finalPrice = array_key_exists('unit_selling_price', $item)
                ? round((float) $item['unit_selling_price'], 2)
                : $originalPrice;

            if ($originalPrice <= 0 || $finalPrice <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_selling_price" =>
                        'Selling prices must be greater than zero.',
                ]);
            }

            $priceChanged = $finalPrice !== $originalPrice;

            $adjustmentReason = trim(
                (string) ($item['price_adjustment_reason'] ?? '')
            );

            if ($priceChanged && $adjustmentReason === '') {
                throw ValidationException::withMessages([
                    "items.{$index}.price_adjustment_reason" =>
                        'A reason is required when changing the selling price.',
                ]);
            }

            if (strlen($adjustmentReason) > 500) {
                throw ValidationException::withMessages([
                    "items.{$index}.price_adjustment_reason" =>
                        'The price adjustment reason cannot exceed 500 characters.',
                ]);
            }

            $baseQuantity = round(
                $quantity * $conversionFactor,
                3
            );

            $totalPrice = round(
                $quantity * $finalPrice,
                2
            );

            $preparedItems[] = [
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'product_name' => $product->name,

                'quantity' => $quantity,
                'conversion_factor' => $conversionFactor,
                'base_quantity' => $baseQuantity,

                'original_unit_selling_price' => $priceChanged
                    ? $originalPrice
                    : null,

                'unit_selling_price' => $finalPrice,

                'price_adjustment_reason' => $priceChanged
                    ? $adjustmentReason
                    : null,

                'price_adjusted_by' => $priceChanged
                    ? auth()->id()
                    : null,

                'total_price' => $totalPrice,
            ];
        }

        return $preparedItems;
    }
}