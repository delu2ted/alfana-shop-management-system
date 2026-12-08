<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SaleItem;
use App\Models\SaleItemBatchAllocation;
use App\Models\StockBatch;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAllocationService
{
    /**
     * Allocate stock batches to a sale item.
     *
     * This method must run inside an existing database transaction.
     * Returns the total cost of the allocated stock.
     */
    public function allocate(SaleItem $saleItem): float
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException(
                'Stock allocation must run inside a database transaction.'
            );
        }

        $requestedQuantity = round((float) $saleItem->base_quantity, 3);

        if ($requestedQuantity <= 0) {
            throw ValidationException::withMessages([
                'items' => 'The quantity being sold must be greater than zero.',
            ]);
        }

        // Lock the product first to serialize stock allocations
        // for the same product.
        $product = Product::query()
            ->whereKey($saleItem->product_id)
            ->lockForUpdate()
            ->firstOrFail();

        // Prevent the same sale item from being allocated more than once.
        $alreadyAllocated = SaleItemBatchAllocation::query()
            ->where('sale_item_id', $saleItem->id)
            ->exists();

        if ($alreadyAllocated) {
            throw new \LogicException(
                'Stock has already been allocated to this sale item.'
            );
        }

        if (!$product->is_active) {
            throw ValidationException::withMessages([
                'items' => "The product {$product->name} is inactive and cannot be sold.",
            ]);
        }
        
        // Retrieve eligible batches and lock them.
        $batchesQuery = StockBatch::query()
            ->where('product_id', $product->id)
            ->where('remaining_quantity', '>', 0)
            ->where(function ($query) {
                $query->whereNull('expiry_date')
                    ->orWhereDate('expiry_date', '>=', now()->toDateString());
            });

        if ($product->track_expiry) {
            // FEFO: earliest expiry date first.
            // Products that track expiry must have an expiry date.
            $batchesQuery
                ->whereNotNull('expiry_date')
                ->orderBy('expiry_date')
                ->orderBy('received_date')
                ->orderBy('id');
        } else {
            // FIFO: oldest received batch first.
            $batchesQuery
                ->orderBy('received_date')
                ->orderBy('id');
        }

        $batches = $batchesQuery
            ->lockForUpdate()
            ->get();

        $availableQuantity = round(
            (float) $batches->sum('remaining_quantity'),
            3
        );

        if ($availableQuantity < $requestedQuantity) {
            throw ValidationException::withMessages([
                'items' => sprintf(
                    'Insufficient stock for %s. Requested: %s, available: %s.',
                    $product->name,
                    number_format($requestedQuantity, 3),
                    number_format($availableQuantity, 3)
                ),
            ]);
        }

        $quantityToAllocate = $requestedQuantity;
        $totalCost = 0;

        foreach ($batches as $batch) {
            if ($quantityToAllocate <= 0) {
                break;
            }

            $batchQuantity = round(
                (float) $batch->remaining_quantity,
                3
            );

            $allocatedQuantity = min(
                $quantityToAllocate,
                $batchQuantity
            );

            $unitCost = round((float) $batch->unit_cost, 2);

            $allocationCost = round(
                $allocatedQuantity * $unitCost,
                2
            );

            // Reduce remaining batch quantity.
            $newRemainingQuantity = round(
                $batchQuantity - $allocatedQuantity,
                3
            );

            $batch->update([
                'remaining_quantity' => $newRemainingQuantity,
            ]);

            // Record which batch supplied the sale item.
            SaleItemBatchAllocation::create([
                'sale_item_id' => $saleItem->id,
                'stock_batch_id' => $batch->id,
                'quantity' => $allocatedQuantity,
                'unit_cost' => $unitCost,
                'total_cost' => $allocationCost,
            ]);

            // Record outgoing stock movement.
            StockMovement::create([
                'product_id' => $product->id,
                'stock_batch_id' => $batch->id,
                'movement_type' => 'sale',
                'quantity' => -$allocatedQuantity,
                'unit_cost' => $unitCost,
                'reference_type' => 'sale',
                'reference_id' => $saleItem->sale_id,
                'notes' => "Stock allocated to sale {$saleItem->sale_id}.",
                'movement_date' => now(),
            ]);

            $totalCost += $allocationCost;

            $quantityToAllocate = round(
                $quantityToAllocate - $allocatedQuantity,
                3
            );
        }

        if ($quantityToAllocate > 0) {
            // This should not occur because availability was checked
            // before allocation. Throwing ensures transaction rollback.
            throw ValidationException::withMessages([
                'items' => 'Stock allocation could not be completed.',
            ]);
        }

        return round($totalCost, 2);
    }
}