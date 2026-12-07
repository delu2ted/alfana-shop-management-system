<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\Supplier;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $query = Supplier::withCount('purchases');

        // Search suppliers.
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by status.
        if ($request->filled('status')) {
            $query->where(
                'is_active',
                $request->status === 'active'
            );
        }

        $suppliers = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $totalSuppliers = Supplier::count();

        $activeSuppliers = Supplier::where('is_active', true)->count();

        $inactiveSuppliers = Supplier::where('is_active', false)->count();

        return view('suppliers.index', compact(
            'suppliers',
            'totalSuppliers',
            'activeSuppliers',
            'inactiveSuppliers'
        ));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(StoreSupplierRequest $request)
    {
        $supplier = Supplier::create([
            'name' => $request->name,
            'contact_person' => $request->contact_person,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'notes' => $request->notes,
            'is_active' => true,
        ]);

        ActivityLogger::log(
            'supplier_created',
            "Created supplier: {$supplier->name}",
            $supplier
        );

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier created successfully.');
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(
        UpdateSupplierRequest $request,
        Supplier $supplier
    ) {
        $oldValues = $supplier->only([
            'name',
            'contact_person',
            'phone',
            'email',
            'address',
            'notes',
        ]);

        $supplier->update([
            'name' => $request->name,
            'contact_person' => $request->contact_person,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'notes' => $request->notes,
        ]);

        ActivityLogger::log(
            'supplier_updated',
            "Updated supplier: {$supplier->name}",
            $supplier,
            [
                'old_values' => $oldValues,
                'new_values' => $supplier->only([
                    'name',
                    'contact_person',
                    'phone',
                    'email',
                    'address',
                    'notes',
                ]),
            ]
        );

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier updated successfully.');
    }

    public function destroy(Supplier $supplier)
    {
        $supplier->update([
            'is_active' => false,
        ]);

        ActivityLogger::log(
            'supplier_deactivated',
            "Deactivated supplier: {$supplier->name}",
            $supplier
        );

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier deactivated successfully.');
    }
}