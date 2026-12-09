<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SalesService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Payment;

class SalesController extends Controller
{
    public function __construct(
        private SalesService $salesService
    ) {}

    /**
     * Display sales history.
     */
    public function index(Request $request)
    {
        $query = Sale::with(['customer', 'creator'])
            ->withCount('items');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('sale_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('sold_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('sold_at', '<=', $request->date_to);
        }

        $sales = $query
            ->latest('sold_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $totalSales = Sale::where('status', 'completed')->count();

        $totalRevenue = Sale::where('status', 'completed')
            ->sum('total_amount');

        return view('sales.index', compact(
            'sales',
            'totalSales',
            'totalRevenue'
        ));
    }

    /**
     * Display the sales creation page.
     */
    public function create()
    {
        $customers = Customer::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('sales.create', compact('customers'));
    }

    /**
     * Search active products for the sales interface.
     */
    public function searchProducts(Request $request)
    {
        $request->validate([
            'search' => ['required', 'string', 'min:1', 'max:100'],
        ]);

        $search = trim($request->search);

        $products = Product::query()
            ->with([
                'units' => function ($query) {
                    $query->where('is_active', true)
                        ->where('is_sale_unit', true)
                        ->orderByDesc('is_base_unit');
                },
            ])
            ->withSum('stockBatches as available_stock', 'remaining_quantity')
            ->where('is_active', true)
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'barcode' => $product->barcode,
                    'available_stock' => (float) ($product->available_stock ?? 0),
                    'units' => $product->units->map(function ($unit) {
                        return [
                            'id' => $unit->id,
                            'unit_name' => $unit->unit_name,
                            'conversion_factor' => (float) $unit->conversion_factor,
                            'selling_price' => (float) $unit->selling_price,
                            'is_base_unit' => $unit->is_base_unit,
                        ];
                    })->values(),
                ];
            });

        return response()->json($products);
    }

    /**
     * Store a sale.
     *
     * Payment processing will be added through PaymentService
     * so that payments, allocations and customer ledger entries
     * are recorded consistently.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.product_unit_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_selling_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.price_adjustment_reason' => [
                'nullable',
                'string',
                'max:500',
            ],
            'prepaid_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'payments' => [
                'nullable',
                'array',
            ],

            'payments.*.payment_method' => [
                'required',
                'in:cash,momo',
            ],

            'payments.*.amount' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'payments.*.reference' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        try {
            $sale = DB::transaction(function () use ($validated) {
                return $this->salesService->createSale($validated);
            });

            return redirect()
                ->route('sales.show', $sale)
                ->with('success', 'Sale recorded successfully.');
        } catch (ValidationException $e) {
            throw $e;
        }
    }

    /**
     * Display an individual sale.
     */
    public function show(Sale $sale)
    {
        $sale->load([
            'customer',
            'creator',
            'items.product',
            'items.productUnit',
            'items.batchAllocations.stockBatch',
            'payments',
            'paymentAllocations.payment',
            'payments.allocations',
        ]);

        return view('sales.show', compact('sale'));
    }
}