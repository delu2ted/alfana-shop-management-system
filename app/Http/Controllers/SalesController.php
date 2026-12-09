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
        $today = now()->toDateString();

        // Sales history
        $query = Sale::with(['customer', 'creator'])
            ->withCount('items')
            ->withSum('paymentAllocations as paid_amount', 'amount');

        if ($request->filled('search')) {
            $search = trim($request->search);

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

        // Only completed sales contribute to revenue.
        $completedSales = Sale::where('status', 'completed');

        // Today's sales count.
        $todaySales = (clone $completedSales)
            ->whereDate('sold_at', $today)
            ->count();

        // Today's revenue.
        $todayRevenue = (clone $completedSales)
            ->whereDate('sold_at', $today)
            ->sum('total_amount');

        // Total completed sales.
        $totalSales = (clone $completedSales)->count();

        // Total revenue.
        $totalRevenue = (clone $completedSales)->sum('total_amount');

        // Actual payments received today.
        // Deposits count when received, not when later applied.
        $paymentsReceivedToday = Payment::whereIn('payment_type', [
            'sale_payment',
            'deposit',
        ])
            ->whereDate('paid_at', $today)
            ->sum('amount');

        // Calculate outstanding balances using actual allocations.
        $allocationTotals = DB::table('payment_allocations')
            ->select('sale_id')
            ->selectRaw('SUM(amount) as paid_amount')
            ->groupBy('sale_id');

        $outstandingBalance = (clone $completedSales)
            ->leftJoinSub(
                $allocationTotals,
                'allocation_totals',
                function ($join) {
                    $join->on('sales.id', '=', 'allocation_totals.sale_id');
                }
            )
            ->selectRaw('
                COALESCE(
                    SUM(
                        GREATEST(
                            sales.total_amount -
                            COALESCE(allocation_totals.paid_amount, 0),
                            0
                        )
                    ),
                    0
                ) as outstanding
            ')
            ->value('outstanding');

        return view('sales.index', compact(
            'sales',
            'todaySales',
            'todayRevenue',
            'paymentsReceivedToday',
            'outstandingBalance',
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
        ]);

        $totalPaid = $sale->paymentAllocations->sum('amount');

        $prepaidApplied = $sale->paymentAllocations
            ->filter(fn ($allocation) =>
                $allocation->payment?->payment_type === 'deposit'
            )
            ->sum('amount');

        $newPaymentsReceived = $sale->paymentAllocations
            ->filter(fn ($allocation) =>
                $allocation->payment?->payment_type === 'sale_payment'
            )
            ->sum('amount');

        $outstandingBalance = max(
            0,
            (float) $sale->total_amount - (float) $totalPaid
        );

        return view('sales.show', compact(
            'sale',
            'totalPaid',
            'prepaidApplied',
            'newPaymentsReceived',
            'outstandingBalance'
        ));
    }
}