<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\StockAllocationService;
use Illuminate\Support\Str;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesService
{
public function __construct(
    private StockAllocationService $stockAllocationService,
    private PaymentService $paymentService,
    private CustomerLedgerService $customerLedgerService
) {}

public function createSale(array $data): Sale
{
    return DB::transaction(function () use ($data) {

        // Validate and retrieve customer, if provided.
        $customer = null;
        $customerId = $data['customer_id'] ?? null;

        if ($customerId !== null && $customerId !== '') {
            if (!$this->isValidId($customerId)) {
                throw ValidationException::withMessages([
                    'customer_id' => 'Please select a valid customer.',
                ]);
            }

            $customer = Customer::query()
                ->whereKey($customerId)
                ->lockForUpdate()
                ->first();

            if (!$customer || !$customer->is_active) {
                throw ValidationException::withMessages([
                    'customer_id' => 'The selected customer is unavailable.',
                ]);
            }
        }

        // Prepare and validate sale items.
        $items = $this->prepareItems($data['items'] ?? []);

        // Calculate subtotal.
        $subtotal = round(
            array_sum(array_column($items, 'total_price')),
            2
        );

        // Validate discount.
        $discountInput = $data['discount'] ?? 0;

        if (
            !is_numeric($discountInput) ||
            !is_finite((float) $discountInput) ||
            (float) $discountInput < 0
        ) {
            throw ValidationException::withMessages([
                'discount' => 'Discount must be a valid amount of zero or greater.',
            ]);
        }

        $discount = round((float) $discountInput, 2);

        if ($discount > $subtotal) {
            throw ValidationException::withMessages([
                'discount' => 'Discount cannot exceed the sale subtotal.',
            ]);
        }

        $totalAmount = round($subtotal - $discount, 2);

        // Generate a unique sale number.
        $saleNumber = 'SALE-' . now()->format('Ymd') . '-' .
            strtoupper((string) Str::ulid());

        // Create the sale.
        $sale = Sale::create([
            'sale_number' => $saleNumber,
            'customer_id' => $customer?->id,
            'created_by' => auth()->id(),
            'sold_at' => now(),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total_amount' => $totalAmount,
            'status' => 'completed',
            'notes' => $data['notes'] ?? null,
        ]);
        // Record the sale as a debit in the customer's ledger.
        if ($customer) {
            $this->customerLedgerService->recordSaleDebit(
                $customer,
                $sale
            );
        }

        // Create sale items and allocate stock.
        foreach ($items as $itemData) {
            $saleItem = $sale->items()->create($itemData);

            $this->stockAllocationService->allocate($saleItem);
        }

        // Process initial payments and prepaid balance.
        $paymentResult = $this->paymentService->processSalePayments(
            $sale,
            $data['payments'] ?? [],
            (float) ($data['prepaid_amount'] ?? 0)
        );

        // Process prepaid funds and new payments.
        $paymentSummary = $this->paymentService->processSaleCheckout(
            $sale,
            [
                'prepaid_amount' => $data['prepaid_amount'] ?? 0,
                'payments' => $data['payments'] ?? [],
            ]
        );

        // Record the customer's sale debit.
        if ($customer !== null) {
            $this->customerLedgerService->recordSaleDebit(
                $customer,
                $sale
            );
        }

        // Record activity.
        ActivityLogger::log(
            'sale_created',
            "Sale {$sale->sale_number} was created.",
            $sale,
            [
                'sale_number' => $sale->sale_number,
                'customer_id' => $customer?->id,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                'items_count' => count($items),
            ]
        );

        return $sale->load([
            'customer',
            'creator',
            'items.product',
            'items.productUnit',
            'items.batchAllocations',
            'payments.allocations',
            'paymentAllocations.payment',
        ]);
    });
}
    /**
     * Validate sale items and calculate quantities and prices.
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
            if (!is_array($item)) {
                throw ValidationException::withMessages([
                    "items.{$index}" => 'Invalid sale item information.',
                ]);
            }

            $productId = $item['product_id'] ?? null;
            $unitId = $item['product_unit_id'] ?? null;
            $quantityInput = $item['quantity'] ?? null;

            if (!$this->isValidId($productId) || !$this->isValidId($unitId)) {
                throw ValidationException::withMessages([
                    "items.{$index}" => 'A valid product and selling unit are required.',
                ]);
            }

            if (!$this->isPositiveNumber($quantityInput)) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" =>
                        'Quantity must be a valid number greater than zero.',
                ]);
            }

            $quantity = round((float) $quantityInput, 3);

            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" =>
                        'Quantity must be greater than zero.',
                ]);
            }

            $product = Product::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if (!$product) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" =>
                        'The selected product does not exist.',
                ]);
            }

            if (!$product->is_active) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" =>
                        'This product is inactive.',
                ]);
            }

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

            $conversionFactor = (float) $unit->conversion_factor;

            if (!$this->isPositiveNumber($conversionFactor)) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_unit_id" =>
                        'The unit has an invalid conversion factor.',
                ]);
            }

            $conversionFactor = round($conversionFactor, 3);

            $originalPrice = (float) $unit->selling_price;

            if (!$this->isPositiveNumber($originalPrice)) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_selling_price" =>
                        'The default selling price must be greater than zero.',
                ]);
            }

            $originalPrice = round($originalPrice, 2);

            if (array_key_exists('unit_selling_price', $item)) {
                $submittedPrice = $item['unit_selling_price'];

                if (!$this->isPositiveNumber($submittedPrice)) {
                    throw ValidationException::withMessages([
                        "items.{$index}.unit_selling_price" =>
                            'Selling price must be a valid number greater than zero.',
                    ]);
                }

                $finalPrice = round((float) $submittedPrice, 2);
            } else {
                $finalPrice = $originalPrice;
            }

            if ($finalPrice <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_selling_price" =>
                        'Selling price must be greater than zero.',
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

            if ($baseQuantity <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" =>
                        'The calculated base quantity is invalid.',
                ]);
            }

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

    /**
     * Check whether a value is a valid positive numeric value.
     */
    private function isPositiveNumber(mixed $value): bool
    {
        return is_numeric($value)
            && is_finite((float) $value)
            && (float) $value > 0;
    }

    /**
     * Check whether an ID is a valid positive integer.
     */
    private function isValidId(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_INT) !== false
            && (int) $value > 0;
    }
}
