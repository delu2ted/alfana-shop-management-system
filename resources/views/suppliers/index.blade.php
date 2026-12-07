@extends('layouts.app')

@section('title', 'Suppliers | Alfana')
@section('page_title', 'Suppliers')
@section('page_subtitle', 'Manage your shop suppliers and supplier information')

@section('content')

<div class="page-header">
    <div>
        <h2>Supplier Management</h2>
        <p>View, add and manage your suppliers.</p>
    </div>

    <a href="{{ route('suppliers.create') }}" class="primary-button">
        + Add Supplier
    </a>
</div>

@if(session('success'))
    <div class="success-message">
        {{ session('success') }}
    </div>
@endif

<div class="category-summary">

    <div class="summary-card">
        <span>Total Suppliers</span>
        <h3>{{ $totalSuppliers }}</h3>
    </div>

    <div class="summary-card">
        <span>Active Suppliers</span>
        <h3>{{ $activeSuppliers }}</h3>
    </div>

    <div class="summary-card">
        <span>Inactive Suppliers</span>
        <h3>{{ $inactiveSuppliers }}</h3>
    </div>

</div>

<div class="table-card">

    <form method="GET" action="{{ route('suppliers.index') }}" class="filter-form">

        <input
            type="text"
            name="search"
            placeholder="Search supplier, contact, phone or email..."
            value="{{ request('search') }}"
        >

        <select name="status">
            <option value="">All Suppliers</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>
                Active
            </option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>
                Inactive
            </option>
        </select>

        <button type="submit" class="primary-button">Search</button>

        <a href="{{ route('suppliers.index') }}" class="secondary-button">
            Reset
        </a>

    </form>

    <div class="table-responsive">

        <table class="data-table">

            <thead>
                <tr>
                    <th>Supplier</th>
                    <th>Contact Person</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Purchases</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                @forelse($suppliers as $supplier)

                    <tr>
                        <td>
                            <strong>{{ $supplier->name }}</strong>
                        </td>

                        <td>{{ $supplier->contact_person ?? '—' }}</td>

                        <td>{{ $supplier->phone ?? '—' }}</td>

                        <td>{{ $supplier->email ?? '—' }}</td>

                        <td>{{ $supplier->purchases_count }}</td>

                        <td>
                            @if($supplier->is_active)
                                <span class="status-badge active">Active</span>
                            @else
                                <span class="status-badge inactive">Inactive</span>
                            @endif
                        </td>

                        <td>
                            <div class="action-buttons">

                                <a href="{{ route('suppliers.edit', $supplier) }}"
                                    class="edit-button">
                                    Edit
                                </a>

                                @if($supplier->is_active)
                                    <form
                                        method="POST"
                                        action="{{ route('suppliers.destroy', $supplier) }}"
                                        onsubmit="return confirm('Are you sure you want to deactivate this supplier?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="delete-button">
                                            Deactivate
                                        </button>
                                    </form>
                                @endif

                            </div>
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="7" class="empty-state">
                            No suppliers found.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div class="pagination-wrapper">
        {{ $suppliers->links() }}
    </div>

</div>

@endsection