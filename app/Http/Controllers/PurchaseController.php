<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseRequest;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Purchase;
use App\Models\PurchaseAttachment;
use App\Models\PurchaseItem;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PurchaseController extends Controller
{
    /**
     * Display purchase history.
     */
    public function index(Request $request)
    {
        $query = Purchase::withCount([
            'items',
            'attachments',
        ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('purchase_number', 'like', "%{$search}%")
                    ->orWhere('wholesaler_name', 'like', "%{$search}%")
                    ->orWhere('receipt_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate(
                'purchase_date',
                '>=',
                $request->date_from
            );
        }

        if ($request->filled('date_to')) {
            $query->whereDate(
                'purchase_date',
                '<=',
                $request->date_to
            );
        }

        $purchases = $query
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $totalPurchases = Purchase::count();

        $totalActualPaid = Purchase::sum('actual_amount_paid');

        $totalInventoryCost = Purchase::sum('total_amount');

        return view('purchases.index', compact(
            'purchases',
            'totalPurchases',
            'totalActualPaid',
            'totalInventoryCost'
        ));
    }

    /**
     * Display the purchase creation form.
     */
    public function create()
    {
        $products = Product::with([
            'units' => function ($query) {
                $query->where('is_active', true)
                    ->where('is_purchase_unit', true);
            },
        ])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('purchases.create', compact('products'));
    }

    /**
     * Store a purchase and update inventory.
     */
    public function store(StorePurchaseRequest $request)
    {
        $validated = $request->validated();

        $storedFiles = [];

        try {
            $purchase = DB::transaction(function () use (
                $validated,
                $request,
                &$storedFiles
            ) {
                $purchaseNumber = 'PUR-'
                    . now()->format('YmdHis')
                    . '-'
                    . Str::upper(Str::random(5));

                $totalAmount = 0;

                foreach ($validated['items'] as $item) {
                    $totalAmount +=
                        (float) $item['quantity'] *
                        (float) $item['unit_cost'];
                }

                $purchase = Purchase::create([
                    'purchase_number' => $purchaseNumber,
                    'supplier_id' => null,
                    'wholesaler_name' => $validated['wholesaler_name'] ?? null,
                    'receipt_number' => $validated['receipt_number'] ?? null,
                    'receipt_amount' => $validated['receipt_amount'] ?? null,
                    'actual_amount_paid' => $validated['actual_amount_paid'],
                    'purchase_date' => $validated['purchase_date'],
                    'total_amount' => $totalAmount,
                    'payment_method' => $validated['payment_method'],
                    'notes' => $validated['notes'] ?? null,
                ]);

                foreach ($validated['items'] as $item) {
                    $product = Product::whereKey($item['product_id'])
                        ->lockForUpdate()
                        ->firstOrFail();

                    $unit = ProductUnit::whereKey($item['product_unit_id'])
                        ->where('product_id', $product->id)
                        ->where('is_active', true)
                        ->where('is_purchase_unit', true)
                        ->firstOrFail();

                    $conversionFactor = (float) $unit->conversion_factor;

                    if ($conversionFactor <= 0) {
                        throw new \RuntimeException(
                            'Invalid product unit conversion factor.'
                        );
                    }

                    $quantity = (float) $item['quantity'];

                    $baseQuantity = $quantity * $conversionFactor;

                    $unitCost = (float) $item['unit_cost'];

                    $totalCost = $quantity * $unitCost;

                    // Cost of one base inventory unit.
                    $baseUnitCost = $unitCost / $conversionFactor;

                    $purchaseItem = PurchaseItem::create([
                        'purchase_id' => $purchase->id,
                        'product_id' => $product->id,
                        'product_unit_id' => $unit->id,
                        'quantity' => $quantity,
                        'conversion_factor' => $conversionFactor,
                        'base_quantity' => $baseQuantity,
                        'unit_cost' => $unitCost,
                        'total_cost' => $totalCost,
                    ]);

                    // Create a separate stock batch for this purchase item.
                    $batch = StockBatch::create([
                        'product_id' => $product->id,
                        'purchase_item_id' => $purchaseItem->id,
                        'batch_number' => $item['batch_number'] ?? null,
                        'received_date' => $validated['purchase_date'],
                        'expiry_date' => $item['expiry_date'] ?? null,
                        'initial_quantity' => $baseQuantity,
                        'remaining_quantity' => $baseQuantity,
                        'unit_cost' => $baseUnitCost,
                    ]);

                    // Record incoming inventory movement.
                    StockMovement::create([
                        'product_id' => $product->id,
                        'stock_batch_id' => $batch->id,
                        'movement_type' => 'purchase',
                        'quantity' => $baseQuantity,
                        'unit_cost' => $baseUnitCost,
                        'reference_type' => 'purchase',
                        'reference_id' => $purchase->id,
                        'notes' => "Stock received from purchase {$purchaseNumber}.",
                        'movement_date' => now(),
                    ]);
                }

                // Store receipt attachments privately.
                foreach ($request->file('receipt_files', []) as $file) {
                    $path = $file->store(
                        'purchases/' . $purchaseNumber,
                        'local'
                    );

                    if (!$path) {
                        throw new \RuntimeException(
                            'Unable to store a purchase receipt.'
                        );
                    }

                    $storedFiles[] = $path;

                    PurchaseAttachment::create([
                        'purchase_id' => $purchase->id,
                        'file_path' => $path,
                        'original_filename' => $file->getClientOriginalName(),
                        'file_type' => $file->getClientMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }

                ActivityLogger::log(
                    'purchase_created',
                    "Recorded purchase {$purchaseNumber}",
                    $purchase,
                    [
                        'total_inventory_cost' => $totalAmount,
                        'actual_amount_paid' => $validated['actual_amount_paid'],
                        'receipt_amount' => $validated['receipt_amount'] ?? null,
                    ]
                );

                return $purchase;
            });

            return redirect()
                ->route('purchases.show', $purchase)
                ->with('success', 'Purchase recorded successfully.');

        } catch (Throwable $exception) {
            // Remove uploaded files if the database transaction fails.
            foreach ($storedFiles as $path) {
                Storage::disk('local')->delete($path);
            }

            report($exception);

            return back()
                ->withInput($request->except('receipt_files'))
                ->withErrors([
                    'purchase' => 'The purchase could not be saved. Please check the information and try again.',
                ]);
        }
    }

    /**
     * Display a purchase and its attachments.
     */
    public function show(Purchase $purchase)
    {
        $purchase->load([
            'items.product',
            'items.productUnit',
            'items.stockBatches',
            'attachments',
        ]);

        return view('purchases.show', compact('purchase'));
    }

    /**
     * Download a private purchase attachment.
     */
    public function downloadAttachment(
        Purchase $purchase,
        PurchaseAttachment $attachment
    ) {
        abort_unless(
            $attachment->purchase_id === $purchase->id,
            404
        );

        abort_unless(
            Storage::disk('local')->exists($attachment->file_path),
            404
        );

        return Storage::disk('local')->download(
            $attachment->file_path,
            $attachment->original_filename
        );
    }
}