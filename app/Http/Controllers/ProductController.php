<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\PriceHistory;
use App\Models\ProductUnit;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category')
            ->withSum('stockBatches as available_stock', 'remaining_quantity');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        }

        $products = $query->latest()->paginate(10)->withQueryString();

        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->get();

        $totalProducts = Product::count();
        $activeProducts = Product::where('is_active', true)->count();
        $inactiveProducts = Product::where('is_active', false)->count();

        return view('products.index', compact(
            'products',
            'categories',
            'totalProducts',
            'activeProducts',
            'inactiveProducts'
        ));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('products.create', compact('categories'));
    }

    public function store(StoreProductRequest $request)
    {
        $data = $request->validated();

        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        try {
            DB::transaction(function () use ($data, $imagePath, &$product) {
                $units = $data['units'];

                $baseUnit = collect($units)->first(
                    fn ($unit) => !empty($unit['is_base_unit'])
                );

                $basePrice = $baseUnit['selling_price'] ?? 0;

                $product = Product::create([
                    'category_id' => $data['category_id'] ?? null,
                    'sku' => null,
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                    'image_path' => $imagePath,
                    'track_expiry' => $data['track_expiry'] ?? false,
                    'low_stock_threshold' => $data['low_stock_threshold'],
                    'current_selling_price' => $basePrice,
                    'is_active' => true,
                ]);
                // Generate a unique SKU using the product ID.
                $product->update([
                    'sku' => 'ALF-' . str_pad($product->id, 4, '0', STR_PAD_LEFT),
                ]);

                foreach ($units as $unit) {
                    $product->units()->create([
                        'unit_name' => $unit['unit_name'],
                        'conversion_factor' => $unit['conversion_factor'],
                        'selling_price' => $unit['selling_price'] ?? null,
                        'is_base_unit' => $unit['is_base_unit'] ?? false,
                        'is_purchase_unit' => $unit['is_purchase_unit'] ?? false,
                        'is_sale_unit' => $unit['is_sale_unit'] ?? false,
                        'is_active' => true,
                    ]);
                }

                ActivityLogger::log(
                    'product_created',
                    "Created product: {$product->name}",
                    $product
                );
            });
        } catch (\Throwable $e) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $e;
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'Product created successfully.');
    }

    public function edit(Product $product)
{
    $product->load('units');

    $unitIds = $product->units->pluck('id');

    $usedUnitIds = collect()
        ->merge(
            DB::table('purchase_items')
                ->whereIn('product_unit_id', $unitIds)
                ->pluck('product_unit_id')
        )
        ->merge(
            DB::table('sale_items')
                ->whereIn('product_unit_id', $unitIds)
                ->pluck('product_unit_id')
        )
        ->unique()
        ->values()
        ->all();

    $categories = Category::where('is_active', true)
        ->orderBy('name')
        ->get();

    return view('products.edit', compact(
        'product',
        'categories',
        'usedUnitIds'
    ));
}

    public function update(UpdateProductRequest $request, Product $product)
    {
        $data = $request->validated();

        $oldImagePath = $product->image_path;
        $newImagePath = $oldImagePath;

        if ($request->boolean('remove_image')) {
            $newImagePath = null;
        }

        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('products', 'public');
        }

        try {
            DB::transaction(function () use ($data, $product, $newImagePath) {
                $units = $data['units'];

                $baseUnit = collect($units)->first(
                    fn ($unit) => !empty($unit['is_base_unit'])
                );

                // Verify that submitted existing units belong to this product.
foreach ($units as $unit) {
            $unitData = [
                'unit_name' => $unit['unit_name'],
                'conversion_factor' => $unit['conversion_factor'],
                'selling_price' => $unit['selling_price'] ?? null,
                'is_base_unit' => $unit['is_base_unit'] ?? false,
                'is_purchase_unit' => $unit['is_purchase_unit'] ?? false,
                'is_sale_unit' => $unit['is_sale_unit'] ?? false,
                'is_active' => true,
            ];

            if (!empty($unit['id'])) {
                $existingUnit = $product->units()
                    ->whereKey($unit['id'])
                    ->first();

                if (!$existingUnit) {
                    throw ValidationException::withMessages([
                        'units' => 'One of the submitted units does not belong to this product.',
                    ]);
                }

                $oldPrice = $existingUnit->selling_price;
                $newPrice = $unitData['selling_price'];

                // Record a price change for this specific unit.
                if (
                    $newPrice !== null &&
                    (
                        $oldPrice === null ||
                        number_format((float) $oldPrice, 2, '.', '') !==
                        number_format((float) $newPrice, 2, '.', '')
                    )
                ) {
                    PriceHistory::create([
                        'product_id' => $product->id,
                        'product_unit_id' => $existingUnit->id,
                        'old_selling_price' => $oldPrice,
                        'new_selling_price' => $newPrice,
                        'effective_date' => now()->toDateString(),
                        'reason' => $oldPrice === null
                            ? 'Initial unit selling price'
                            : 'Unit selling price updated',
                    ]);
                }

                $existingUnit->update($unitData);
            } else {
                $newUnit = $product->units()->create($unitData);

                // Record the initial selling price of a newly created unit.
                if ($newUnit->selling_price !== null) {
                    PriceHistory::create([
                        'product_id' => $product->id,
                        'product_unit_id' => $newUnit->id,
                        'old_selling_price' => null,
                        'new_selling_price' => $newUnit->selling_price,
                        'effective_date' => now()->toDateString(),
                        'reason' => 'Initial unit selling price',
                    ]);
                }
            }
        }

                $newBasePrice = $baseUnit['selling_price'] ?? 0;
                $oldBasePrice = (float) $product->current_selling_price;

                $product->update([
                    'category_id' => $data['category_id'] ?? null,
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                    'image_path' => $newImagePath,
                    'track_expiry' => $data['track_expiry'] ?? false,
                    'low_stock_threshold' => $data['low_stock_threshold'],
                    'current_selling_price' => $newBasePrice,
                ]);

                

                $submittedIds = collect($units)
                    ->pluck('id')
                    ->filter()
                    ->values();

                // Existing units not included in the form are deactivated.
                $product->units()
                    ->whereNotIn('id', $submittedIds)
                    ->update(['is_active' => false]);

                ActivityLogger::log(
                    'product_updated',
                    "Updated product: {$product->name}",
                    $product
                );
            });
        } catch (\Throwable $e) {
            if ($newImagePath && $newImagePath !== $oldImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $e;
        }

        if ($oldImagePath && $oldImagePath !== $newImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $product->update(['is_active' => false]);

        ActivityLogger::log(
            'product_deactivated',
            "Deactivated product: {$product->name}",
            $product
        );

        return redirect()
            ->route('products.index')
            ->with('success', 'Product deactivated successfully.');
    }
}