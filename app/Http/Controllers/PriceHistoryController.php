<?php

namespace App\Http\Controllers;

use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Http\Request;

class PriceHistoryController extends Controller
{
    public function index(Request $request)
    {
        $query = PriceHistory::with([
            'product.category',
            'productUnit',
        ]);

        // Search by product, unit or reason.
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->whereHas('product', function ($productQuery) use ($search) {
                    $productQuery->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('productUnit', function ($unitQuery) use ($search) {
                    $unitQuery->where('unit_name', 'like', "%{$search}%");
                })
                ->orWhere('reason', 'like', "%{$search}%");
            });
        }

        // Filter by product.
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // Filter by unit.
        if ($request->filled('product_unit_id')) {
            $query->where('product_unit_id', $request->product_unit_id);
        }

        // Filter by date range.
        if ($request->filled('date_from')) {
            $query->whereDate('effective_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('effective_date', '<=', $request->date_to);
        }

        $priceHistories = $query
            ->latest('effective_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $products = Product::orderBy('name')->get();

        $units = ProductUnit::with('product')
            ->whereHas('priceHistories')
            ->orderBy('unit_name')
            ->get();

        $totalChanges = PriceHistory::count();

        $changesThisMonth = PriceHistory::whereMonth(
            'effective_date',
            now()->month
        )->whereYear(
            'effective_date',
            now()->year
        )->count();

        $productsAffected = PriceHistory::distinct('product_id')
            ->count('product_id');

        return view('price-histories.index', compact(
            'priceHistories',
            'products',
            'units',
            'totalChanges',
            'changesThisMonth',
            'productsAffected'
        ));
    }
}