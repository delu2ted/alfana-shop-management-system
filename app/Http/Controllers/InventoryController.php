<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockBatch;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\Category;


class InventoryController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        $thirtyDaysFromNow = now()->addDays(30)->toDateString();

        /*
        |--------------------------------------------------------------------------
        | Stock Summary Subquery
        |--------------------------------------------------------------------------
        |
        | Physical quantity includes all remaining stock.
        | Sellable quantity excludes expired batches.
        |
        */

        $stockSummary = DB::table('stock_batches')
            ->select('product_id')

            ->selectRaw(
                'COALESCE(SUM(remaining_quantity), 0) as physical_quantity'
            )

            ->selectRaw(
                'COALESCE(SUM(
                    CASE
                        WHEN expiry_date IS NULL OR expiry_date >= ?
                        THEN remaining_quantity
                        ELSE 0
                    END
                ), 0) as sellable_quantity',
                [$today]
            )

            ->selectRaw(
                'COALESCE(SUM(
                    CASE
                        WHEN expiry_date < ?
                        THEN remaining_quantity
                        ELSE 0
                    END
                ), 0) as expired_quantity',
                [$today]
            )

            ->selectRaw(
                'COALESCE(SUM(
                    CASE
                        WHEN expiry_date IS NULL OR expiry_date >= ?
                        THEN remaining_quantity * unit_cost
                        ELSE 0
                    END
                ), 0) as sellable_value',
                [$today]
            )

            ->selectRaw(
                'COALESCE(SUM(
                    CASE
                        WHEN expiry_date < ?
                        THEN remaining_quantity * unit_cost
                        ELSE 0
                    END
                ), 0) as expired_value',
                [$today]
            )

            ->groupBy('product_id');


        /*
        |--------------------------------------------------------------------------
        | Active Products With Stock Information
        |--------------------------------------------------------------------------
        */

        $products = Product::query()
            ->where('products.is_active', true)

            ->leftJoinSub(
                $stockSummary,
                'stock_summary',
                function ($join) {
                    $join->on(
                        'products.id',
                        '=',
                        'stock_summary.product_id'
                    );
                }
            )

            ->select('products.*')

            ->selectRaw(
                'COALESCE(stock_summary.physical_quantity, 0) as physical_quantity'
            )

            ->selectRaw(
                'COALESCE(stock_summary.sellable_quantity, 0) as sellable_quantity'
            )

            ->selectRaw(
                'COALESCE(stock_summary.expired_quantity, 0) as expired_quantity'
            )

            ->selectRaw(
                'COALESCE(stock_summary.sellable_value, 0) as sellable_value'
            )

            ->selectRaw(
                'COALESCE(stock_summary.expired_value, 0) as expired_value'
            )

            ->with('category')

            ->get();


        /*
        |--------------------------------------------------------------------------
        | Summary Statistics
        |--------------------------------------------------------------------------
        */

        $totalProducts = $products->count();

        $productsInStock = $products
            ->filter(fn ($product) => $product->sellable_quantity > 0)
            ->count();

        $outOfStock = $products
            ->filter(fn ($product) => $product->sellable_quantity <= 0)
            ->count();

        $lowStockProducts = $products
            ->filter(function ($product) {
                return $product->sellable_quantity > 0
                    && $product->low_stock_threshold > 0
                    && $product->sellable_quantity <= $product->low_stock_threshold;
            });

        $totalPhysicalQuantity = $products->sum('physical_quantity');

        $totalSellableQuantity = $products->sum('sellable_quantity');

        $inventoryValue = $products->sum('sellable_value');

        $expiredQuantity = $products->sum('expired_quantity');

        $expiredValue = $products->sum('expired_value');


        /*
        |--------------------------------------------------------------------------
        | Expired Stock
        |--------------------------------------------------------------------------
        */

        $expiredBatches = StockBatch::query()
            ->with('product')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', $today)
            ->where('remaining_quantity', '>', 0)
            ->whereHas('product', function ($query) {
                $query->where('is_active', true);
            })
            ->orderBy('expiry_date')
            ->limit(10)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Expiring Soon
        |--------------------------------------------------------------------------
        */

        $expiringBatches = StockBatch::query()
            ->with('product')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $thirtyDaysFromNow)
            ->where('remaining_quantity', '>', 0)
            ->whereHas('product', function ($query) {
                $query->where('is_active', true);
            })
            ->orderBy('expiry_date')
            ->limit(10)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Low Stock Products
        |--------------------------------------------------------------------------
        */

        $lowStockList = $lowStockProducts
            ->sortBy('sellable_quantity')
            ->take(10)
            ->values();


        /*
        |--------------------------------------------------------------------------
        | Inventory Value By Category
        |--------------------------------------------------------------------------
        */

        $categoryValues = DB::table('stock_batches')
            ->join('products', 'stock_batches.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')

            ->where('products.is_active', true)

            ->where(function ($query) use ($today) {
                $query->whereNull('stock_batches.expiry_date')
                    ->orWhereDate('stock_batches.expiry_date', '>=', $today);
            })

            ->selectRaw(
                "COALESCE(categories.name, 'Uncategorized') as category_name"
            )

            ->selectRaw(
                'SUM(stock_batches.remaining_quantity * stock_batches.unit_cost) as inventory_value'
            )

            ->groupBy('products.category_id', 'categories.name')

            ->orderByDesc('inventory_value')

            ->get();


        /*
        |--------------------------------------------------------------------------
        | Recent Stock Movements
        |--------------------------------------------------------------------------
        */

        $recentMovements = StockMovement::query()
            ->with(['product', 'stockBatch'])
            ->whereHas('product', function ($query) {
                $query->where('is_active', true);
            })
            ->orderByDesc('movement_date')
            ->limit(10)
            ->get();


        return view('inventory.index', compact(
            'totalProducts',
            'productsInStock',
            'outOfStock',
            'lowStockProducts',
            'lowStockList',
            'totalPhysicalQuantity',
            'totalSellableQuantity',
            'inventoryValue',
            'expiredQuantity',
            'expiredValue',
            'expiredBatches',
            'expiringBatches',
            'categoryValues',
            'recentMovements'
        ));

    }
    public function batches(Request $request)
    {
        $today = now()->toDateString();
        $thirtyDaysFromNow = now()->addDays(30)->toDateString();

        $query = StockBatch::query()
            ->with([
                'product.category',
                'purchaseItem.purchase',
            ])
            ->whereHas('product');

        // Search by product, SKU, batch number or purchase reference.
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")

                    ->orWhereHas('product', function ($productQuery) use ($search) {
                        $productQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%")
                            ->orWhere('barcode', 'like', "%{$search}%");
                    })

                    ->orWhereHas('purchaseItem.purchase', function ($purchaseQuery) use ($search) {
                        $purchaseQuery->where('purchase_number', 'like', "%{$search}%")
                            ->orWhere('receipt_number', 'like', "%{$search}%")
                            ->orWhere('wholesaler_name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by product.
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // Filter by category.
        if ($request->filled('category_id')) {
            $categoryId = $request->category_id;

            $query->whereHas('product', function ($q) use ($categoryId) {
                $q->where('category_id', $categoryId);
            });
        }

        // Filter by batch status.
        if ($request->filled('status')) {
            switch ($request->status) {
                case 'depleted':
                    $query->where('remaining_quantity', '<=', 0);
                    break;

                case 'expired':
                    $query->where('remaining_quantity', '>', 0)
                        ->whereNotNull('expiry_date')
                        ->whereDate('expiry_date', '<', $today);
                    break;

                case 'expiring':
                    $query->where('remaining_quantity', '>', 0)
                        ->whereNotNull('expiry_date')
                        ->whereDate('expiry_date', '>=', $today)
                        ->whereDate('expiry_date', '<=', $thirtyDaysFromNow);
                    break;

                case 'available':
                    $query->where('remaining_quantity', '>', 0)
                        ->where(function ($q) use ($thirtyDaysFromNow) {
                            $q->whereNull('expiry_date')
                                ->orWhereDate('expiry_date', '>', $thirtyDaysFromNow);
                        });
                    break;
            }
        }

        // Keep batches with the nearest expiry dates first.
        $batches = $query
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        // Batch statistics.
        $statistics = [
            'total' => StockBatch::count(),

            'available' => StockBatch::where('remaining_quantity', '>', 0)
                ->where(function ($q) use ($thirtyDaysFromNow) {
                    $q->whereNull('expiry_date')
                        ->orWhereDate('expiry_date', '>', $thirtyDaysFromNow);
                })
                ->count(),

            'expiring' => StockBatch::where('remaining_quantity', '>', 0)
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '>=', $today)
                ->whereDate('expiry_date', '<=', $thirtyDaysFromNow)
                ->count(),

            'expired' => StockBatch::where('remaining_quantity', '>', 0)
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<', $today)
                ->count(),

            'depleted' => StockBatch::where('remaining_quantity', '<=', 0)
                ->count(),
        ];

        return view('inventory.batches', compact(
            'batches',
            'products',
            'categories',
            'statistics'
        ));
    }

    public function showBatch(StockBatch $batch)
    {
        $batch->load([
            'product.category',
            'purchaseItem.purchase.supplier',
            'movements' => function ($query) {
                $query->orderByDesc('movement_date');
            },
            'saleItemAllocations.saleItem.sale.customer',
        ]);

        // Quantity calculations
        $initialQuantity = (float) $batch->initial_quantity;
        $remainingQuantity = (float) $batch->remaining_quantity;

        $consumedQuantity = max(
            0,
            $initialQuantity - $remainingQuantity
        );

        // Stock valuation
        $unitCost = (float) $batch->unit_cost;

        $initialValue = $initialQuantity * $unitCost;
        $remainingValue = $remainingQuantity * $unitCost;
        $consumedValue = $consumedQuantity * $unitCost;

        // Sales allocation summary
        $totalSoldQuantity = $batch->saleItemAllocations->sum(
            fn ($allocation) => (float) $allocation->quantity
        );

        $totalSalesCost = $batch->saleItemAllocations->sum(
            fn ($allocation) => (float) $allocation->total_cost
        );

        // Actual recorded stock movements
        $totalMovementQuantity = $batch->movements->sum(
            fn ($movement) => (float) $movement->quantity
        );

        return view('inventory.batch-details', compact(
            'batch',
            'initialQuantity',
            'remainingQuantity',
            'consumedQuantity',
            'unitCost',
            'initialValue',
            'remainingValue',
            'consumedValue',
            'totalSoldQuantity',
            'totalSalesCost',
            'totalMovementQuantity'
        ));
    }


    
}