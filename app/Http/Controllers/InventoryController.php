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
}